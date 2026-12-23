<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use CodeIgniter\CodeIgniter;
use Closure;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Driver\DriverInterface;
use RizkyMiff\Spectator\Runtime\WorkerRuntime;
use RuntimeException;
use Throwable;

/** @internal */
final class SwooleDriver implements DriverInterface
{
    public function __construct(private RuntimeState $state, private Closure $boot, private ?Closure $serverFactory = null) {}

    public function start(): int
    {
        $serverClass = $this->state->server === 'openswoole' ? 'OpenSwoole\\Http\\Server' : 'Swoole\\Http\\Server';
        if (! class_exists($serverClass)) {
            throw new RuntimeException('Missing server extension. Install ext-' . $this->state->server . '.');
        }
        if ($this->serverFactory !== null) {
            $server = ($this->serverFactory)($serverClass, $this->state->host, $this->state->port);
        } else {
            $mode = defined('SWOOLE_PROCESS') ? SWOOLE_PROCESS : 3;
            $sock = defined('SWOOLE_SOCK_TCP') ? SWOOLE_SOCK_TCP : 1;
            $server = new $serverClass($this->state->host, $this->state->port, $mode, $sock);
        }
        $server->set([
            'enable_coroutine' => false,
            'worker_num' => $this->state->workers,
            'max_request' => $this->state->maxRequests,
        ]);
        $pid = null;
        $handlers = [];
        $server->on('Start', function (object $server) use (&$pid): void {
            $pid = (int) ($server->master_pid ?? 0);
            $directory = dirname($this->state->pidFile);
            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException('Unable to create pid directory.');
            }
            file_put_contents($this->state->pidFile, (string) $pid, LOCK_EX);
        });
        $server->on('Shutdown', function () use (&$pid): void {
            if ($pid !== null && is_file($this->state->pidFile) && trim((string) file_get_contents($this->state->pidFile)) === (string) $pid) {
                unlink($this->state->pidFile);
            }
        });
        $server->on('WorkerStart', function (object $server, int $workerId) use (&$handlers): void {
            try {
                $app = ($this->boot)();
                if (! $app instanceof CodeIgniter) {
                    throw new RuntimeException('Worker boot callback must return CodeIgniter.');
                }
                $app->setContext('web');
                $handlers[$workerId] = new SwooleRequestHandler(new WorkerRuntime($app), new RequestMapper(), new ResponseWriter());
            } catch (Throwable $e) {
                log_message('critical', 'Spectator worker boot failed: {message}', ['message' => $e->getMessage()]);
                if (method_exists($server, 'stop')) {
                    $server->stop((int) ($server->worker_id ?? 0), true);
                }
            }
        });
        $server->on('Request', function (object $request, object $response) use ($server, &$handlers): void {
            $workerId = (int) ($server->worker_id ?? 0);
            $handler = $handlers[$workerId] ?? null;
            if (! $handler instanceof SwooleRequestHandler) {
                $response->status(503);
                $response->end('Worker unavailable');
                return;
            }
            $raw = [];
            foreach (['server', 'header', 'get', 'post', 'cookie', 'files'] as $key) {
                $value = $request->{$key} ?? [];
                $raw[$key] = is_array($value) ? $value : [];
            }
            $body = method_exists($request, 'rawContent') ? $request->rawContent() : '';
            $handler->handle($raw, is_string($body) ? $body : '', new NativeResponseAdapter($response), function () use ($server): void {
                if (method_exists($server, 'stop') && isset($server->worker_id)) {
                    $server->stop((int) $server->worker_id, true);
                    return;
                }
                log_message('critical', 'Unable to recycle dirty Spectator worker; reloading server as last resort.');
                if (method_exists($server, 'reload')) {
                    $server->reload();
                } else {
                    $server->shutdown();
                }
            });
        });
        return $server->start() === false ? 1 : 0;
    }
}
