<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

if (! function_exists('log_message')) {
    function log_message(string $level, string $message, array $context = []): void {}
}

if (! function_exists('config')) {
    function config(string $name): object
    {
        return (new ReflectionClass($name))->newInstanceWithoutConstructor();
    }
}

if (! function_exists('service')) {
    function service(string $name): object
    {
        if ($name === 'superglobals') {
            return \CodeIgniter\Config\Services::superglobals();
        }
        throw new RuntimeException('No test service is registered for ' . $name . '.');
    }
}

if (! defined('COMPOSER_PATH')) {
    define('COMPOSER_PATH', dirname(__DIR__) . '/composer.json');
}

if (! defined('CI_DEBUG')) {
    define('CI_DEBUG', false);
}
