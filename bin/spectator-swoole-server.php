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
    $rawState = file_get_contents($argv[1]);
    if ($rawState === false) {
        throw new RuntimeException('Unable to read Spectator runtime state.');
    }
    $stateData = json_decode($rawState, true, 512, JSON_THROW_ON_ERROR);
    if (! is_array($stateData) || ! is_string($stateData['projectRoot'] ?? null)) {
        throw new RuntimeException('Invalid Spectator runtime project root.');
    }
    $autoload = rtrim($stateData['projectRoot'], '/\\') . '/vendor/autoload.php';
    if (! is_file($autoload)) {
        throw new RuntimeException('Application Composer autoloader was not found.');
    }
    require $autoload;
    $state = RuntimeState::fromFile($argv[1]);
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
