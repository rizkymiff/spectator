<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use Closure;
use CodeIgniter\CodeIgniter;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Runtime\RunnerInterface;
use RizkyMiff\Spectator\Runtime\WorkerRuntime;
use RuntimeException;
use Throwable;

/** @internal */
final class SwooleRunner implements RunnerInterface
{
    /**
     * @param Closure(): mixed                            $application
     * @param Closure(string, string, int): object|null   $serverFactory
     */
    public function __construct(
        private RuntimeState $state,
        private Closure $application,
        private ?Closure $serverFactory = null,
    ) {
    }

    public function run(): int
    {
        /** @var class-string $serverClass */
        $serverClass = $this->state->server === 'openswoole' ? 'OpenSwoole\\Http\\Server' : 'Swoole\\Http\\Server';

        if ($this->serverFactory === null && ! class_exists($serverClass)) {
            throw new RuntimeException('Missing server extension. Install ext-' . $this->state->server . '.');
        }

        if ($this->serverFactory !== null) {
            $server = ($this->serverFactory)($serverClass, $this->state->host, $this->state->port);
        } else {
            $mode = defined('SWOOLE_PROCESS') ? SWOOLE_PROCESS : 3;
            $sock = defined('SWOOLE_SOCK_TCP') ? SWOOLE_SOCK_TCP : 1;
            $server = new $serverClass($this->state->host, $this->state->port, $mode, $sock);
        }

        $this->invokeServer($server, 'set', [[
            'enable_coroutine' => false,
            'worker_num' => $this->state->workers,
            'max_request' => $this->state->maxRequests,
        ]]);
        $pid = null;
        $handlers = [];

        $this->invokeServer($server, 'on', ['Start', function (object $server) use (&$pid): void {
            $pid = (int) ($server->master_pid ?? 0);

            $directory = dirname($this->state->pidFile);
            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException('Unable to create pid directory.');
            }

            file_put_contents($this->state->pidFile, (string) $pid, LOCK_EX);
        }]);

        $this->invokeServer($server, 'on', ['Shutdown', function () use (&$pid): void {
            if (
                $pid !== null
                && is_file($this->state->pidFile)
                && trim((string) file_get_contents($this->state->pidFile)) === (string) $pid
            ) {
                unlink($this->state->pidFile);
            }
        }]);

        $this->invokeServer(
            $server,
            'on',
            ['WorkerStart', function (object $server, int $workerId) use (&$handlers): void {
                try {
                    $app = ($this->application)();
                    if (! $app instanceof CodeIgniter) {
                        throw new RuntimeException('Worker boot callback must return CodeIgniter.');
                    }
                    $app->setContext('web');
                    $handlers[$workerId] = new SwooleRequestHandler(
                        new WorkerRuntime($app),
                        new RequestMapper(),
                        new ResponseWriter(),
                    );
                } catch (Throwable $e) {
                    log_message(
                        'critical',
                        'Spectator worker boot failed: {message}',
                        ['message' => $e->getMessage()],
                    );
                    $this->recycleWorker($server, $workerId, 'worker boot failure');
                }
            }],
        );

        $this->invokeServer(
            $server,
            'on',
            ['Request', function (object $request, object $response) use ($server, &$handlers): void {
                $rawWorkerId = $server->worker_id ?? null;
                $workerId = is_int($rawWorkerId) ? $rawWorkerId : null;
                $handler = $handlers[$workerId] ?? null;
                if (! $handler instanceof SwooleRequestHandler) {
                    if (is_callable([$response, 'status']) && is_callable([$response, 'end'])) {
                        call_user_func([$response, 'status'], 503);
                        call_user_func([$response, 'end'], 'Worker unavailable');
                    }

                    return;
                }

                $raw = [];
                foreach (['server', 'header', 'get', 'post', 'cookie', 'files'] as $key) {
                    $value = $request->{$key} ?? [];
                    $raw[$key] = is_array($value) ? $value : [];
                }
                $body = method_exists($request, 'rawContent') ? $request->rawContent() : '';

                $handler->handle(
                    $raw,
                    is_string($body) ? $body : '',
                    new NativeResponseAdapter($response),
                    function () use ($server, $workerId): void {
                        $this->recycleWorker($server, $workerId, 'dirty request');
                    },
                );
            }],
        );

        return $this->invokeServer($server, 'start') === false ? 1 : 0;
    }

    private function recycleWorker(object $server, ?int $workerId, string $reason): void
    {
        if ($workerId !== null && is_callable([$server, 'stop'])) {
            try {
                if (call_user_func([$server, 'stop'], $workerId, true) !== false) {
                    return;
                }
                throw new RuntimeException('stop() returned false.');
            } catch (Throwable $e) {
                log_message(
                    'critical',
                    'Spectator worker stop failed during {reason}: {message}',
                    ['reason' => $reason, 'message' => $e->getMessage()],
                );
            }
        } else {
            log_message(
                'critical',
                'Spectator worker stop unavailable during {reason}; trying server fallback.',
                ['reason' => $reason],
            );
        }

        foreach (['reload', 'shutdown'] as $method) {
            if (! is_callable([$server, $method])) {
                continue;
            }

            try {
                if ($server->$method() !== false) {
                    return;
                }
                throw new RuntimeException($method . '() returned false.');
            } catch (Throwable $e) {
                log_message(
                    'critical',
                    'Spectator server {method} fallback failed during {reason}: {message}',
                    ['method' => $method, 'reason' => $reason, 'message' => $e->getMessage()],
                );
            }
        }

        log_message('critical', 'Unable to recycle Spectator worker during {reason}.', ['reason' => $reason]);
    }

    /** @param list<mixed> $arguments */
    private function invokeServer(object $server, string $method, array $arguments = []): mixed
    {
        if (! is_callable([$server, $method])) {
            throw new RuntimeException('Swoole server does not support ' . $method . '.');
        }
        return $server->$method(...$arguments);
    }
}
