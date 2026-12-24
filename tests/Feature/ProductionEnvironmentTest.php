<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

final class ProductionEnvironmentTest extends FeatureTestCase
{
    public function testDefaultCiEventsBufferResetKeepsWorkerResponseHealthyOutsideTesting(): void
    {
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__) . '/Fixture/production-worker-smoke.php'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 2),
        );
        self::assertIsResource($process);

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        self::assertSame(0, $exitCode, $stderr);
        self::assertSame(['status' => 200, 'body' => 'hello'], json_decode($stdout, true, 512, JSON_THROW_ON_ERROR));
    }
}
