<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

/** @internal */
final readonly class WorkerRequest
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $query
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $server
     * @param array<string, mixed>  $post
     * @param array<string, mixed>  $files
     */
    public function __construct(
        public string $method,
        public string $uri,
        public string $protocolVersion = '1.1',
        public array $headers = [],
        public array $query = [],
        public array $cookies = [],
        public array $server = [],
        public string $body = '',
        public array $post = [],
        public array $files = [],
    ) {
    }
}
