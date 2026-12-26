<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Config\Spectator;
use RuntimeException;

final class RuntimeStateTest extends TestCase
{
    public function testOptionsResolveRelativePidPathAndStateRoundTrips(): void
    {
        $config = (new \ReflectionClass(Spectator::class))->newInstanceWithoutConstructor();
        $config->server = 'swoole';
        $config->pidFile = 'writable/spectator.pid';
        $state = RuntimeState::fromOptions(
            $config,
            '/srv/app',
            '/srv/app/app/Config/Paths.php',
            '0.0.0.0',
            9090,
            2,
            50,
        );
        $path = sys_get_temp_dir() . '/spectator-state-' . uniqid('', true) . '.json';

        try {
            $state->write($path);
            $loaded = RuntimeState::fromFile($path);
            self::assertSame('0.0.0.0', $loaded->host);
            self::assertSame(9090, $loaded->port);
            self::assertSame(2, $loaded->workers);
            self::assertSame('/srv/app/writable/spectator.pid', $loaded->pidFile);
        } finally {
            @unlink($path);
        }
    }

    public function testInvalidServerAndNumericSettingsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RuntimeState('roadrunner', '127.0.0.1', 8080, 1, 1, '/tmp/s.pid', '/tmp', '/tmp/Paths.php');
    }

    public function testMalformedJsonIsRejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'spectator-state-');
        self::assertNotFalse($path);
        file_put_contents($path, '{');

        try {
            $this->expectException(RuntimeException::class);
            RuntimeState::fromFile($path);
        } finally {
            @unlink($path);
        }
    }
}
