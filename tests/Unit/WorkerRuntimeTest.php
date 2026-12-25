<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\CodeIgniter;
use CodeIgniter\Config\Services;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\ResponseInterface;
use Config\WorkerMode;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Runtime\DirtyWorkerException;
use RizkyMiff\Spectator\Runtime\WorkerRequest;
use RizkyMiff\Spectator\Runtime\WorkerRuntime;
use RuntimeException;

final class WorkerRuntimeTest extends TestCase
{
    public function testResetsApplicationAndHandlesSequentialRequests(): void
    {
        $app = $this->createAppMock([$this->createResponse('first'), $this->createResponse('second')]);
        $runtime = new TestWorkerRuntime($app, new WorkerMode());

        $first = $runtime->handle(new WorkerRequest('GET', '/first'));
        $second = $runtime->handle(new WorkerRequest('GET', '/second'));

        self::assertSame('first', $first->body);
        self::assertSame('second', $second->body);
        self::assertFalse(Services::has('request'));
        self::assertFalse(Services::has('uri'));
    }

    public function testCleanupFailureMarksWorkerDirtyAndKeepsBuiltResponse(): void
    {
        $runtime = new FailingCleanupWorkerRuntime(
            $this->createAppMock([$this->createResponse('saved')]),
            new WorkerMode(),
        );

        try {
            $runtime->handle(new WorkerRequest('GET', '/save'));
            self::fail('Expected cleanup failure to mark the worker dirty.');
        } catch (DirtyWorkerException $exception) {
            self::assertTrue($exception->buffersRestored);
            self::assertSame('saved', $exception->response?->body);
            self::assertContains('gc', $runtime->completedSteps);
            self::assertContains('database: cleanup failed', $exception->cleanupErrors);
        }
    }

    public function testExceptionRenderingFailureStillAttemptsAllCleanupSteps(): void
    {
        $app = $this->createThrowingAppMock(new RuntimeException('handler failed'), true);
        $runtime = new FailingRenderWorkerRuntime($app, new WorkerMode());

        try {
            $runtime->handle(new WorkerRequest('GET', '/failure'));
            self::fail('Expected failed exception rendering to mark the worker dirty.');
        } catch (DirtyWorkerException $exception) {
            self::assertNull($exception->response);
            self::assertTrue($exception->buffersRestored);
            self::assertContains('exception-handler: render failed', $exception->cleanupErrors);
            self::assertContains('gc', $runtime->completedSteps);
        }
    }

    public function testReconnectFailureStillRendersAndCleansRequest(): void
    {
        $app = $this->createAppMock([]);
        $runtime = new FailingReconnectWorkerRuntime(
            $app,
            new WorkerMode(),
            $this->createResponse('reconnect failed'),
        );

        $response = $runtime->handle(new WorkerRequest('GET', '/reconnect'));

        self::assertSame('reconnect failed', $response->body);
        self::assertContains('gc', $runtime->completedSteps);
    }

    public function testResetsConfiguredEventListenersBetweenRequests(): void
    {
        $cleanup = new \ReflectionMethod(Events::class, 'cleanupForWorkerMode');

        if ($cleanup->getNumberOfParameters() === 0) {
            self::markTestSkipped('CodeIgniter 4.7.0 has no resetEventListeners support.');
        }

        $called = false;
        Events::on('spectator-test-reset', static function () use (&$called): void {
            $called = true;
        });
        $config = new WorkerMode();
        $config->resetEventListeners = ['spectator-test-reset'];

        try {
            $runtime = new TestWorkerRuntime($this->createAppMock([$this->createResponse('ok')]), $config);
            $runtime->handle(new WorkerRequest('GET', '/reset-events'));
            Events::trigger('spectator-test-reset');
        } finally {
            Events::removeAllListeners('spectator-test-reset');
        }

        self::assertFalse($called);
    }

    /** @param list<ResponseInterface> $responses */
    private function createAppMock(array $responses): CodeIgniter
    {
        $app = $this->getMockBuilder(CodeIgniter::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['resetForWorkerMode', 'setContext', 'setRequest', 'run'])
            ->getMock();
        $app->expects(self::exactly(count($responses)))->method('resetForWorkerMode');
        $app->expects(self::exactly(count($responses)))->method('run')->willReturnOnConsecutiveCalls(...$responses);

        return $app;
    }

    private function createThrowingAppMock(RuntimeException $exception, bool $throwInHandler = false): CodeIgniter
    {
        $app = $this->getMockBuilder(CodeIgniter::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['resetForWorkerMode', 'setContext', 'setRequest', 'run'])
            ->getMock();
        $app->expects(self::once())->method('resetForWorkerMode');

        if ($throwInHandler) {
            $app->expects(self::once())->method('run')->willThrowException($exception);
        } else {
            $app->expects(self::never())->method('run');
        }

        return $app;
    }

    private function createResponse(string $body): ResponseInterface
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('headers')->willReturn([]);
        $response->method('getCookies')->willReturn([]);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getReasonPhrase')->willReturn('OK');
        $response->method('getBody')->willReturn($body);

        return $response;
    }
}

class TestWorkerRuntime extends WorkerRuntime
{
    protected function reconnect(): void
    {
    }
}

final class FailingCleanupWorkerRuntime extends TestWorkerRuntime
{
    /** @var list<string> */
    public array $completedSteps = [];

    /** @return array<string, callable(): void> */
    protected function cleanupSteps(
        \RizkyMiff\Spectator\Bridge\RequestBridge $bridge,
        \RizkyMiff\Spectator\Runtime\OutputCapture $capture,
    ): array {
        $steps = parent::cleanupSteps($bridge, $capture);
        $steps['database'] = static function (): void {
            throw new RuntimeException('cleanup failed');
        };
        $steps['gc'] = function (): void {
            $this->completedSteps[] = 'gc';
        };

        return $steps;
    }
}

final class FailingRenderWorkerRuntime extends TestWorkerRuntime
{
    /** @var list<string> */
    public array $completedSteps = [];

    protected function renderException(\Throwable $exception): ResponseInterface
    {
        throw new RuntimeException('render failed', 0, $exception);
    }

    /** @return array<string, callable(): void> */
    protected function cleanupSteps(
        \RizkyMiff\Spectator\Bridge\RequestBridge $bridge,
        \RizkyMiff\Spectator\Runtime\OutputCapture $capture,
    ): array {
        $steps = parent::cleanupSteps($bridge, $capture);

        foreach ($steps as $name => $cleanup) {
            $steps[$name] = function () use ($name, $cleanup): void {
                $cleanup();
                $this->completedSteps[] = $name;
            };
        }

        return $steps;
    }
}

final class FailingReconnectWorkerRuntime extends TestWorkerRuntime
{
    /** @var list<string> */
    public array $completedSteps = [];

    public function __construct(CodeIgniter $app, WorkerMode $workerConfig, private ResponseInterface $fallback)
    {
        parent::__construct($app, $workerConfig);
    }

    protected function reconnect(): void
    {
        throw new RuntimeException('reconnect failed');
    }

    protected function renderException(\Throwable $exception): ResponseInterface
    {
        return $this->fallback;
    }

    /** @return array<string, callable(): void> */
    protected function cleanupSteps(
        \RizkyMiff\Spectator\Bridge\RequestBridge $bridge,
        \RizkyMiff\Spectator\Runtime\OutputCapture $capture,
    ): array {
        $steps = parent::cleanupSteps($bridge, $capture);

        foreach ($steps as $name => $cleanup) {
            $steps[$name] = function () use ($name, $cleanup): void {
                $cleanup();
                $this->completedSteps[] = $name;
            };
        }

        return $steps;
    }
}
