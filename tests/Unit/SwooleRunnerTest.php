<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\CodeIgniter;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Driver\Swoole\SwooleRunner;
use RuntimeException;

final class SwooleRunnerTest extends TestCase
{
    public function testInjectedServerFactoryRunsAndConfiguresServer(): void
    {
        $server = new FakeSwooleServer();
        $state = new RuntimeState(
            'swoole',
            '127.0.0.1',
            8080,
            3,
            10,
            sys_get_temp_dir() . '/spectator-driver.pid',
            '/tmp',
            '/tmp/Paths.php',
        );
        $runner = new SwooleRunner($state, static fn () => null, static fn () => $server);

        self::assertSame(0, $runner->run());
        self::assertSame(['enable_coroutine' => false, 'worker_num' => 3, 'max_request' => 10], $server->settings);
        self::assertArrayHasKey('WorkerStart', $server->callbacks);
        self::assertArrayHasKey('Request', $server->callbacks);
    }

    public function testWorkerBootRejectsNonCodeIgniterApplication(): void
    {
        $server = new ThrowingStopSwooleServer();
        $state = new RuntimeState(
            'swoole',
            '127.0.0.1',
            8080,
            1,
            10,
            sys_get_temp_dir() . '/spectator-driver.pid',
            '/tmp',
            '/tmp/Paths.php',
        );
        $runner = new SwooleRunner($state, static fn (): mixed => null, static fn () => $server);
        $runner->run();
        ($server->callbacks['WorkerStart'])($server, 4);

        self::assertSame([[4, true]], $server->stoppedWorkers);
    }

    public function testWorkerBootFailureFallsBackWhenStopThrows(): void
    {
        $server = new ThrowingStopSwooleServer();
        $state = new RuntimeState(
            'swoole',
            '127.0.0.1',
            8080,
            1,
            10,
            sys_get_temp_dir() . '/spectator-driver.pid',
            '/tmp',
            '/tmp/Paths.php',
        );
        $runner = new SwooleRunner(
            $state,
            static function (): void {
                throw new RuntimeException('boot failed');
            },
            static fn () => $server,
        );
        $runner->run();

        ($server->callbacks['WorkerStart'])($server, 4);

        self::assertSame([[4, true]], $server->stoppedWorkers);
        self::assertSame(1, $server->reloadCalls);
    }

    public function testDirtyRequestFallsBackWhenStopThrows(): void
    {
        $server = new ThrowingStopSwooleServer();
        $app = $this->getMockBuilder(CodeIgniter::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['resetForWorkerMode', 'setContext', 'setRequest', 'run'])
            ->getMock();
        $app->method('resetForWorkerMode')->willThrowException(new RuntimeException('reset failed'));
        $state = new RuntimeState(
            'swoole',
            '127.0.0.1',
            8080,
            1,
            10,
            sys_get_temp_dir() . '/spectator-driver.pid',
            '/tmp',
            '/tmp/Paths.php',
        );
        $runner = new SwooleRunner($state, static fn () => $app, static fn () => $server);
        $runner->run();
        ($server->callbacks['WorkerStart'])($server, 4);
        ($server->callbacks['Request'])(new FakeSwooleRequest(), new FakeSwooleResponse());

        self::assertSame([[4, true]], $server->stoppedWorkers);
        self::assertSame(1, $server->reloadCalls);
    }

    public function testWorkerBootFailureTriesShutdownWhenReloadFallbackThrows(): void
    {
        $server = new ThrowingStopSwooleServer();
        $server->throwOnReload = true;
        $state = new RuntimeState(
            'swoole',
            '127.0.0.1',
            8080,
            1,
            10,
            sys_get_temp_dir() . '/spectator-driver.pid',
            '/tmp',
            '/tmp/Paths.php',
        );
        $runner = new SwooleRunner(
            $state,
            static function (): void {
                throw new RuntimeException('boot failed');
            },
            static fn () => $server,
        );
        $runner->run();
        ($server->callbacks['WorkerStart'])($server, 4);

        self::assertSame(1, $server->reloadCalls);
        self::assertSame(1, $server->shutdownCalls);
    }
}

final class FakeSwooleServer
{
    /** @var array<string, mixed> */
    public array $settings = [];
    /** @var array<string, callable> */
    public array $callbacks = [];

    public function set(array $settings): void
    {
        $this->settings = $settings;
    }

    public function on(string $event, callable $callback): void
    {
        $this->callbacks[$event] = $callback;
    }

    public function start(): bool
    {
        return true;
    }
}

final class ThrowingStopSwooleServer
{
    public int $worker_id = 4;
    public int $reloadCalls = 0;
    public int $shutdownCalls = 0;
    public bool $throwOnReload = false;
    /** @var list<array{int, bool}> */
    public array $stoppedWorkers = [];
    /** @var array<string, callable> */
    public array $callbacks = [];

    public function set(array $settings): void
    {
    }

    public function on(string $event, callable $callback): void
    {
        $this->callbacks[$event] = $callback;
    }

    public function start(): bool
    {
        return true;
    }

    public function stop(int $workerId, bool $reload = false): void
    {
        $this->stoppedWorkers[] = [$workerId, $reload];

        throw new RuntimeException('stop failed');
    }

    public function reload(): void
    {
        $this->reloadCalls++;

        if ($this->throwOnReload) {
            throw new RuntimeException('reload failed');
        }
    }

    public function shutdown(): void
    {
        $this->shutdownCalls++;
    }
}

final class FakeSwooleRequest
{
    public array $server = ['request_method' => 'GET', 'request_uri' => '/'];
    public array $header = [];
    public array $get = [];
    public array $post = [];
    public array $cookie = [];
    public array $files = [];

    public function rawContent(): string
    {
        return '';
    }
}

final class FakeSwooleResponse
{
    public int $statusCode = 0;
    public string $body = '';

    public function status(int $status, string $reason = ''): void
    {
        throw new RuntimeException('response write failed');
    }

    public function header(string $name, string $value): void
    {
    }

    public function cookie(
        string $name,
        string $value,
        int $expires,
        string $path,
        string $domain,
        bool $secure,
        bool $httpOnly,
    ): void {
    }

    public function write(string $body): void
    {
        $this->body .= $body;
    }

    public function end(): void
    {
    }
}
