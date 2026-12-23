<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

use RuntimeException;
use Throwable;

/** @internal */
final class DirtyWorkerException extends RuntimeException
{
    /** @param list<string> $cleanupErrors */
    public function __construct(
        public readonly ?WorkerResponse $response,
        public readonly bool $buffersRestored,
        public readonly array $cleanupErrors,
        ?Throwable $previous = null,
    ) {
        parent::__construct('Worker is dirty: ' . implode('; ', $cleanupErrors), 0, $previous);
    }
}
