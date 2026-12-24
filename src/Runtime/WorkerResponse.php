<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

/** @internal */
final readonly class WorkerResponse
{
    /**
     * @param array<string, string> $headers
     * @param list<WorkerCookie>    $cookies
     */
    public function __construct(
        public int $status = 200,
        public string $reason = '',
        public array $headers = [],
        public array $cookies = [],
        public string $body = '',
    ) {
    }
}
