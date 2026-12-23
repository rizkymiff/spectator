<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\CodeIgniter;
use CodeIgniter\Config\Services;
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
        $runtime = new WorkerRuntime($app, new WorkerMode());

        $first = $runtime->handle(new WorkerRequest('GET', '/first'));
        $second = $runtime->handle(new WorkerRequest('GET', '/second'));

        self::assertSame('first', $first->body);
        self::assertSame('second', $second->body);
        self::assertFalse(Services::has('request'));
        self::assertFalse(Services::has('uri'));
    }

    public function testCleanupFailureMarksWorkerDirtyAndKeepsBuiltResponse(): void
    {
        $runtime = new FailingCleanupWorkerRuntime($this->createAppMock([$this->createResponse('saved')]), new WorkerMode());

        try {
            $runtime->handle(new WorkerRequest('GET', '/save'));
            self::fail('Expected cleanup failure to mark the worker dirty.');
        } catch (DirtyWorkerException $exception) {
            self::assertTrue($exception->buffersRestored);
            self::assertSame('saved', $exception->response?->body);
        }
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

final class FailingCleanupWorkerRuntime extends WorkerRuntime
{
    /** @return array<string, callable(): void> */
    protected function cleanupSteps(\RizkyMiff\Spectator\Bridge\RequestBridge $bridge, \RizkyMiff\Spectator\Runtime\OutputCapture $capture): array
    {
        $steps = parent::cleanupSteps($bridge, $capture);
        $steps['injected-failure'] = static function (): void {
            throw new RuntimeException('cleanup failed');
        };

        return $steps;
    }
}
