<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Driver\Swoole\SwooleDriver;

final class SwooleDriverTest extends TestCase
{
    public function testInjectedServerFactoryRunsAndConfiguresServer(): void
    {
        $server = new FakeSwooleServer();
        $state = new RuntimeState('swoole', '127.0.0.1', 8080, 3, 10, sys_get_temp_dir() . '/spectator-driver.pid', '/tmp', '/tmp/Paths.php');
        $driver = new SwooleDriver($state, static fn () => null, static fn () => $server);

        self::assertSame(0, $driver->start());
        self::assertSame(['enable_coroutine' => false, 'worker_num' => 3, 'max_request' => 10], $server->settings);
        self::assertArrayHasKey('WorkerStart', $server->callbacks);
        self::assertArrayHasKey('Request', $server->callbacks);
    }
}

final class FakeSwooleServer
{
    /** @var array<string, mixed> */
    public array $settings = [];
    /** @var array<string, callable> */
    public array $callbacks = [];
    public function set(array $settings): void { $this->settings = $settings; }
    public function on(string $event, callable $callback): void { $this->callbacks[$event] = $callback; }
    public function start(): bool { return true; }
}
