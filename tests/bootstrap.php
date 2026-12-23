<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

if (! function_exists('log_message')) {
    function log_message(string $level, string $message, array $context = []): void {}
}
