<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

use CodeIgniter\Config\Services;
use RizkyMiff\Spectator\Runtime\WorkerRequest;
use RizkyMiff\Spectator\Runtime\WorkerRuntime;

final class WorkerRuntimeTest extends FeatureTestCase
{
    public function testHandlesRealRoutesAndMergesCapturedOutput(): void
    {
        $runtime = new WorkerRuntime($this->app);

        self::assertSame('hello', $runtime->handle(new WorkerRequest('GET', '/hello'))->body);
        self::assertSame('prefixbody', $runtime->handle(new WorkerRequest('GET', '/output'))->body);
    }

    public function testSequentialRequestsResetLeakyServicesAndPreserveConfiguredService(): void
    {
        Services::resetSingle('fixturePersistent');
        $runtime = new WorkerRuntime($this->app);

        $mutated = $runtime->handle(new WorkerRequest('GET', '/mutate'));
        $inspected = $runtime->handle(new WorkerRequest('GET', '/inspect', query: ['leak' => 'yes']));
        $data = json_decode($inspected->body, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(1, json_decode($mutated->body, true, 512, JSON_THROW_ON_ERROR)['count']);
        self::assertSame(1, $data['persistent']);
        self::assertNull($data['leaky']);
        self::assertNull($data['serverLeak']);
        self::assertSame('yes', $data['queryLeak']);
    }

    public function testRouteExceptionIsRenderedAsResponse(): void
    {
        $response = (new WorkerRuntime($this->app))->handle(new WorkerRequest('GET', '/exception'));

        self::assertSame(500, $response->status);
        self::assertNotSame('', $response->body);
    }

    public function testClearsActiveSessionAfterRequest(): void
    {
        $runtime = new WorkerRuntime($this->app);

        self::assertSame('active', $runtime->handle(new WorkerRequest('GET', '/leaky-session'))->body);
        self::assertSame(PHP_SESSION_NONE, session_status());

        $state = json_decode(
            $runtime->handle(new WorkerRequest('GET', '/session-state'))->body,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertNull($state['probe']);
        self::assertSame('', $state['sessionId']);
    }

    public function testClearsSessionDataWithoutNativeSessionAfterRequest(): void
    {
        $runtime = new WorkerRuntime($this->app);

        self::assertSame('set', $runtime->handle(new WorkerRequest('GET', '/session-set'))->body);

        $state = json_decode(
            $runtime->handle(new WorkerRequest('GET', '/session-state'))->body,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertNull($state['probe']);
    }

    public function testRollsBackUncommittedDatabaseTransactionBeforeNextRequest(): void
    {
        $runtime = new WorkerRuntime($this->app);

        self::assertSame('open', $runtime->handle(new WorkerRequest('GET', '/uncommitted-transaction'))->body);
        self::assertSame('0', $runtime->handle(new WorkerRequest('GET', '/inspect-transaction'))->body);
    }
}
