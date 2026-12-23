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
}
