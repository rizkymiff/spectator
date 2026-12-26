<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\ProcessManager;

final class ProcessManagerTest extends TestCase
{
    public function testReadPidRejectsMissingAndMalformedPidFiles(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'spectator-pid-');
        self::assertNotFalse($path);

        try {
            $manager = new ProcessManager();
            self::assertNull($manager->readPid($path));
            file_put_contents($path, '0');
            self::assertNull($manager->readPid($path));
            file_put_contents($path, '12345');
            self::assertSame(12345, $manager->readPid($path));
        } finally {
            @unlink($path);
        }
    }

    public function testRunForegroundReturnsChildExitStatus(): void
    {
        self::assertSame(7, (new ProcessManager())->runForeground([PHP_BINARY, '-r', 'exit(7);'], sys_get_temp_dir()));
    }

    public function testDoesNotTreatAnotherLiveProcessAsSpectator(): void
    {
        if (! function_exists('posix_kill')) {
            self::markTestSkipped('The ext-posix extension is required.');
        }

        self::assertFalse((new ProcessManager())->isRunning(getmypid(), __FILE__, __FILE__));
    }

    public function testRecognizesLiveProcessWithMatchingServerArguments(): void
    {
        if (! function_exists('posix_kill')) {
            self::markTestSkipped('The ext-posix extension is required.');
        }

        $entryPoint = tempnam(sys_get_temp_dir(), 'spectator-server-');
        $stateFile = tempnam(sys_get_temp_dir(), 'spectator-state-');
        self::assertNotFalse($entryPoint);
        self::assertNotFalse($stateFile);
        file_put_contents($entryPoint, "<?php sleep(30);\n");
        $process = proc_open(
            [PHP_BINARY, $entryPoint, $stateFile],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
        );
        self::assertIsResource($process);

        try {
            usleep(50_000);
            $status = proc_get_status($process);
            self::assertTrue((new ProcessManager())->isRunning($status['pid'], $entryPoint, $stateFile));
        } finally {
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }

            proc_terminate($process);
            proc_close($process);
            unlink($entryPoint);
            unlink($stateFile);
        }
    }
}
