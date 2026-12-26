<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\CodeIgniter;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Driver\Swoole\SwooleRunner;
use RizkyMiff\Spectator\Runtime\SpectatorRuntime;

final class SpectatorRuntimeTest extends TestCase
{
    public function testRunnerBootsApplicationClosureWithContextOncePerWorker(): void
    {
        $state = new RuntimeState(
            'swoole',
            '127.0.0.1',
            8080,
            2,
            10,
            sys_get_temp_dir() . '/spectator-runtime.pid',
            '/tmp',
            '/tmp/Paths.php',
        );
        $app = $this->getMockBuilder(CodeIgniter::class)
            ->disableOriginalConstructor()
            ->getMock();
        $calls = [];
        $server = null;
        $runtime = new SpectatorRuntime(
            $state,
            static function (array $context) use (&$calls, $app): CodeIgniter {
                $calls[] = $context;

                return $app;
            },
            ['worker' => 'context'],
            static function (string $class, string $host, int $port) use (&$server): object {
                $server = new SpectatorRuntimeFakeServer();

                return $server;
            },
        );

        $runner = $runtime->getRunner();

        self::assertInstanceOf(SwooleRunner::class, $runner);
        self::assertSame([], $calls);
        self::assertSame(0, $runner->run());
        self::assertInstanceOf(SpectatorRuntimeFakeServer::class, $server);
        self::assertSame([], $calls);

        ($server->callbacks['WorkerStart'])($server, 0);
        ($server->callbacks['WorkerStart'])($server, 1);

        self::assertSame([['worker' => 'context'], ['worker' => 'context']], $calls);
    }
}

final class SpectatorRuntimeFakeServer
{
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
}
