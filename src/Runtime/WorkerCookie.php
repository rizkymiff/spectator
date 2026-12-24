<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

/** @internal */
final readonly class WorkerCookie
{
    public function __construct(
        public string $name,
        public string $value,
        public int $expires = 0,
        public string $path = '',
        public string $domain = '',
        public bool $secure = false,
        public bool $httpOnly = true,
        public string $sameSite = '',
        public bool $raw = false,
    ) {
    }
}
