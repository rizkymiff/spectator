<?php

declare(strict_types=1);

if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGUSR1, static function (): void {});
    pcntl_signal(SIGTERM, static function (): void {
        exit(0);
    });
}

while (true) {
    usleep(100_000);
}
