<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

use CodeIgniter\CLI\CLI;
use RizkyMiff\Spectator\Commands\ReloadCommand;
use RizkyMiff\Spectator\Commands\StatusCommand;
use RizkyMiff\Spectator\Commands\StopCommand;
use RuntimeException;

final class LifecycleCommandsTest extends FeatureTestCase
{
    public function testLifecycleCommandsHandleMissingAndMalformedPidFiles(): void
    {
        $pidFile = ROOTPATH . 'writable/spectator.pid';
        @unlink($pidFile);
        $this->setOptions([]);

        self::assertSame(0, (new StopCommand(service('logger'), service('commands')))->run([]));
        self::assertSame(1, (new ReloadCommand(service('logger'), service('commands')))->run([]));
        self::assertSame(0, (new StatusCommand(service('logger'), service('commands')))->run([]));

        file_put_contents($pidFile, 'not-a-pid');
        self::assertSame(0, (new StatusCommand(service('logger'), service('commands')))->run([]));
        self::assertFileDoesNotExist($pidFile);
    }

    public function testReloadAndStopSignalOnlyTheMatchingServerProcess(): void
    {
        if (! function_exists('pcntl_async_signals') || ! function_exists('posix_kill')) {
            self::markTestSkipped('pcntl and posix extensions are required for signal command coverage.');
        }

        $directory = WRITEPATH . 'spectator';

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create lifecycle fixture directory.');
        }

        $stateFile = $directory . '/runtime.json';
        $pidFile = ROOTPATH . 'writable/spectator.pid';
        $entryPoint = dirname(__DIR__, 2) . '/bin/spectator-swoole-server.php';
        file_put_contents($stateFile, '{}');
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/../Fixture/fake-server.php', $entryPoint, $stateFile],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );

        if (! is_resource($process)) {
            self::fail('Unable to start lifecycle fake server.');
        }

        fclose($pipes[0]);

        try {
            $status = proc_get_status($process);
            file_put_contents($pidFile, (string) $status['pid']);
            usleep(50_000);
            $this->setOptions([]);

            self::assertSame(0, (new ReloadCommand(service('logger'), service('commands')))->run([]));
            self::assertSame(0, (new StopCommand(service('logger'), service('commands')))->run([]));
        } finally {
            $status = proc_get_status($process);

            if ($status['running']) {
                proc_terminate($process);
            }

            proc_close($process);
            @unlink($pidFile);
            @unlink($stateFile);
            $this->setOptions([]);
        }
    }

    /** @param list<string> $options */
    private function setOptions(array $options): void
    {
        $_SERVER['argv'] = ['phpunit', ...$options];
        CLI::init();
    }
}
