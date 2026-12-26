<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\CLI;

use InvalidArgumentException;
use RizkyMiff\Spectator\Config\Spectator;
use RuntimeException;

/** @internal */
final readonly class RuntimeState
{
    public function __construct(
        public string $server,
        public string $host,
        public int $port,
        public int $workers,
        public int $maxRequests,
        public string $pidFile,
        public string $projectRoot,
        public string $pathsFile,
    ) {
        if (! in_array($server, ['swoole', 'openswoole'], true)) {
            $message = $server === 'roadrunner'
                ? 'RoadRunner support is planned for a future release.'
                : 'Server must be swoole or openswoole.';

            throw new InvalidArgumentException($message);
        }

        if ($host === '' || $pidFile === '' || $projectRoot === '' || $pathsFile === '') {
            throw new InvalidArgumentException('Host, pidFile, projectRoot, and pathsFile must be non-empty.');
        }

        if ($port < 1 || $port > 65535 || $workers < 1 || $maxRequests < 1) {
            throw new InvalidArgumentException(
                'Port must be 1..65535 and worker/maxRequests values must be at least 1.',
            );
        }
    }

    public static function fromOptions(
        Spectator $config,
        string $projectRoot,
        string $pathsFile,
        ?string $host = null,
        ?int $port = null,
        ?int $workers = null,
        ?int $maxRequests = null,
    ): self {
        $root = rtrim($projectRoot, DIRECTORY_SEPARATOR);
        $pid = $config->pidFile;

        if (! str_starts_with($pid, DIRECTORY_SEPARATOR)) {
            $pid = $root . DIRECTORY_SEPARATOR . $pid;
        }

        return new self(
            $config->server,
            $host ?? $config->host,
            $port ?? $config->port,
            $workers ?? $config->workers,
            $maxRequests ?? $config->maxRequests,
            $pid,
            $root,
            $pathsFile,
        );
    }

    public function write(string $path): void
    {
        $json = json_encode(get_object_vars($this), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        if (file_put_contents($path, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write Spectator runtime state.');
        }
    }

    public static function fromFile(string $path): self
    {
        $raw = file_get_contents($path);

        if ($raw === false) {
            throw new RuntimeException('Unable to read Spectator runtime state: ' . $path);
        }

        try {
            $state = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('Invalid Spectator runtime JSON.', 0, $e);
        }

        if (! is_array($state)) {
            throw new RuntimeException('Invalid Spectator runtime state.');
        }

        $server = $state['server'] ?? null;
        $host = $state['host'] ?? null;
        $pidFile = $state['pidFile'] ?? null;
        $projectRoot = $state['projectRoot'] ?? null;
        $pathsFile = $state['pathsFile'] ?? null;

        if (
            ! is_string($server)
            || ! is_string($host)
            || ! is_string($pidFile)
            || ! is_string($projectRoot)
            || ! is_string($pathsFile)
        ) {
            throw new RuntimeException('Invalid Spectator runtime state.');
        }

        $port = $state['port'] ?? null;
        $workers = $state['workers'] ?? null;
        $maxRequests = $state['maxRequests'] ?? null;

        if (! is_int($port) || ! is_int($workers) || ! is_int($maxRequests)) {
            throw new RuntimeException('Invalid Spectator runtime state.');
        }

        return new self(
            $server,
            $host,
            $port,
            $workers,
            $maxRequests,
            $pidFile,
            $projectRoot,
            $pathsFile,
        );
    }
}
