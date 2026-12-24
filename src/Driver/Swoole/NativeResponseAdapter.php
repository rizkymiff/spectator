<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use RizkyMiff\Spectator\Runtime\WorkerCookie;
use RuntimeException;

/** @internal */
final class NativeResponseAdapter implements ResponseAdapter
{
    public function __construct(private object $response)
    {
    }

    public function status(int $status, string $reason = ''): void
    {
        $this->invoke('status', [$status, $reason]);
    }

    public function header(string $name, string $value): void
    {
        $this->invoke('header', [$name, $value]);
    }

    public function cookie(WorkerCookie $cookie): void
    {
        $args = [
            $cookie->name,
            $cookie->value,
            $cookie->expires,
            $cookie->path,
            $cookie->domain,
            $cookie->secure,
            $cookie->httpOnly,
        ];

        $method = $cookie->raw && method_exists($this->response, 'rawcookie') ? 'rawcookie' : 'cookie';
        if (method_exists($this->response, $method)) {
            try {
                if ((new \ReflectionMethod($this->response, $method))->getNumberOfParameters() >= 8) {
                    $args[] = $cookie->sameSite;
                }
            } catch (\ReflectionException) {
                // The method existence check above already protects the call.
            }
        }

        if ($cookie->raw && method_exists($this->response, 'rawcookie')) {
            $this->response->rawcookie(...$args);

            return;
        }

        if (! method_exists($this->response, 'cookie')) {
            throw new RuntimeException('Swoole response object does not support cookies.');
        }
        $this->response->cookie(...$args);
    }

    public function write(string $body): void
    {
        if ($body !== '') {
            $this->invoke('write', [$body]);
        }
    }

    public function end(): void
    {
        $this->invoke('end');
    }

    /** @param list<mixed> $arguments */
    private function invoke(string $method, array $arguments = []): mixed
    {
        if (! is_callable([$this->response, $method])) {
            throw new RuntimeException('Swoole response object does not support ' . $method . '.');
        }

        return call_user_func_array([$this->response, $method], $arguments);
    }
}
