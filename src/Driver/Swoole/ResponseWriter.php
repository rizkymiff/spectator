<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use RizkyMiff\Spectator\Runtime\WorkerResponse;

/** @internal */
final class ResponseWriter
{
    public function write(ResponseAdapter $adapter, WorkerResponse $response): void
    {
        $adapter->status($response->status, $response->reason);

        foreach ($response->headers as $name => $value) {
            $adapter->header($name, $value);
        }

        foreach ($response->cookies as $cookie) {
            $adapter->cookie($cookie);
        }

        $adapter->write($response->body);
        $adapter->end();
    }
}
