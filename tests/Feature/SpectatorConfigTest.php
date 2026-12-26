<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

use CodeIgniter\Boot;
use RizkyMiff\Spectator\Config\Spectator;

final class SpectatorConfigTest extends FeatureTestCase
{
    public function testPackageConfigDefaults(): void
    {
        $config = new Spectator();

        self::assertSame('swoole', $config->server);
        self::assertSame('127.0.0.1', $config->host);
        self::assertSame(8080, $config->port);
        self::assertSame(4, $config->workers);
        self::assertSame(1000, $config->maxRequests);
        self::assertStringEndsWith('spectator.pid', $config->pidFile);
    }

    public function testFixtureBootsInWorkerMode(): void
    {
        if (method_exists(Boot::class, 'isWorkerMode')) {
            self::assertTrue(Boot::isWorkerMode());
        }

        self::assertSame('testing', ENVIRONMENT);
        self::assertSame($this->app, service('codeigniter'));
    }
}
