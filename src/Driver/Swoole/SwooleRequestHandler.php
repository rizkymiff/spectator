<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use RizkyMiff\Spectator\Runtime\DirtyWorkerException;
use RizkyMiff\Spectator\Runtime\WorkerResponse;
use RizkyMiff\Spectator\Runtime\WorkerRuntime;
use Throwable;

/** @internal */
final class SwooleRequestHandler
{
    public function __construct(
        private WorkerRuntime $runtime,
        private RequestMapper $mapper,
        private ResponseWriter $writer,
    ) {
    }

    /** @param array<string, mixed> $raw */
    public function handle(array $raw, string $rawBody, ResponseAdapter $adapter, callable $recycle): void
    {
        try {
            $request = $this->mapper->map($raw, $rawBody);
            $response = $this->runtime->handle($request);
            $this->writer->write($adapter, $response);

            return;
        } catch (DirtyWorkerException $e) {
            log_message(
                'error',
                'Spectator worker is dirty; buffers restored: {buffersRestored}; cleanup errors: {errors}',
                [
                    'buffersRestored' => $e->buffersRestored ? 'yes' : 'no',
                    'errors' => implode('; ', $e->cleanupErrors),
                ],
            );
            $response = $e->buffersRestored && $e->response !== null ? $e->response : $this->internalError();
        } catch (Throwable $e) {
            log_message('error', 'Spectator request failed: {message}', ['message' => $e->getMessage()]);
            $response = $this->internalError();
        }

        try {
            $this->writer->write($adapter, $response);
        } catch (Throwable $e) {
            log_message('error', 'Spectator response write failed: {message}', ['message' => $e->getMessage()]);
        } finally {
            $this->recycle($recycle);
        }
    }

    private function recycle(callable $recycle): void
    {
        try {
            $recycle();
        } catch (Throwable $e) {
            log_message('error', 'Spectator worker recycle failed: {message}', ['message' => $e->getMessage()]);
        }
    }

    private function internalError(): WorkerResponse
    {
        return new WorkerResponse(
            500,
            'Internal Server Error',
            ['content-type' => 'text/plain; charset=UTF-8'],
            [],
            'Internal Server Error',
        );
    }
}
