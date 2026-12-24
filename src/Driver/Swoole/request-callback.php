<?php

use RizkyMiff\Spectator\Driver\Swoole\NativeResponseAdapter;
use RizkyMiff\Spectator\Driver\Swoole\SwooleRequestHandler;

/** @var object $server */
/** @var array<int, SwooleRequestHandler> $handlers */
/** @var \Closure(?int, string): void $recycleWorker */
return function (object $request, object $response) use ($server, &$handlers, $recycleWorker): void {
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
        static function () use ($workerId, $recycleWorker): void {
            $recycleWorker($workerId, 'dirty request');
        },
    );
};
