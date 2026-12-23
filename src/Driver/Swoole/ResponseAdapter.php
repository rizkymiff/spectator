<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use RizkyMiff\Spectator\Runtime\WorkerCookie;

/** @internal */
interface ResponseAdapter
{
    public function status(int $status, string $reason = ''): void;
    public function header(string $name, string $value): void;
    public function cookie(WorkerCookie $cookie): void;
    public function write(string $body): void;
    public function end(): void;
}
