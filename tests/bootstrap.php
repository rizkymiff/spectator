<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

if (! function_exists('log_message')) {
    function log_message(string $level, string $message, array $context = []): void
    {
        \RizkyMiff\Spectator\Tests\Support\LogRecorder::record($level, $message, $context);
    }
}

if (! function_exists('config')) {
    function config(string $name): object
    {
        $class = str_contains($name, '\\') ? $name : 'Config\\' . $name;

        return (new ReflectionClass($class))->newInstanceWithoutConstructor();
    }
}

if (! function_exists('service')) {
    function service(string $name): object
    {
        return \Config\Services::$name();
    }
}

if (! defined('COMPOSER_PATH')) {
    define('COMPOSER_PATH', dirname(__DIR__) . '/vendor/autoload.php');
}

if (! defined('CI_DEBUG')) {
    define('CI_DEBUG', false);
}
