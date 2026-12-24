<?php

declare(strict_types=1);

define('ENVIRONMENT', 'production');
$_SERVER['CI_ENVIRONMENT'] = 'production';
$_ENV['CI_ENVIRONMENT'] = 'production';
putenv('CI_ENVIRONMENT=production');
define('FCPATH', dirname(__DIR__) . '/Fixture/runtime/public/');
define('SUPPORTPATH', dirname(__DIR__) . '/_support/');
require dirname(__DIR__, 2) . '/vendor/autoload.php';

$app = CodeIgniter\Boot::bootWorker(new Config\Paths());
$response = (new RizkyMiff\Spectator\Runtime\WorkerRuntime($app))
    ->handle(new RizkyMiff\Spectator\Runtime\WorkerRequest('GET', '/hello'));

fwrite(STDOUT, json_encode(['status' => $response->status, 'body' => $response->body], JSON_THROW_ON_ERROR));
