<?php

declare(strict_types=1);

use CodeIgniter\Boot;
use Config\Paths;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\CLI\ServerPaths;
use RizkyMiff\Spectator\Driver\Swoole\SwooleDriver;

if (! isset($argv[1])) {
    fwrite(STDERR, "Usage: spectator-swoole-server.php <runtime-state.json>\n");
    exit(2);
}

try {
    $state = RuntimeState::fromFile($argv[1]);
    require $state->projectRoot . '/vendor/autoload.php';
    require $state->pathsFile;
    $paths = new Paths();
    ServerPaths::define($paths->appDirectory, $paths->testsDirectory);
    require $paths->systemDirectory . '/Boot.php';
    $boot = static fn () => Boot::bootWorker($paths);
    exit((new SwooleDriver($state, $boot))->start());
} catch (Throwable $e) {
    fwrite(STDERR, 'Spectator server startup failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
