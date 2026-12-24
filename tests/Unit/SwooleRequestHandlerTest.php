<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Driver\Swoole\RequestMapper;
use RizkyMiff\Spectator\Driver\Swoole\ResponseAdapter;
use RizkyMiff\Spectator\Driver\Swoole\ResponseWriter;
use RizkyMiff\Spectator\Driver\Swoole\SwooleRequestHandler;
use RizkyMiff\Spectator\Runtime\DirtyWorkerException;
use RizkyMiff\Spectator\Runtime\WorkerCookie;
use RizkyMiff\Spectator\Runtime\WorkerRequest;
use RizkyMiff\Spectator\Runtime\WorkerResponse;
use RizkyMiff\Spectator\Runtime\WorkerRuntime;
use RizkyMiff\Spectator\Tests\Support\LogRecorder;
use RuntimeException;
use Throwable;

final class SwooleRequestHandlerTest extends TestCase
{
    public function testSendsBuiltResponseBeforeRecyclingDirtyWorker(): void
    {
        $adapter = new HandlerResponseAdapter();
        $response = new WorkerResponse(201, 'Created', [], [], 'saved');
        $handler = new SwooleRequestHandler(
            new HandlerRuntime(new DirtyWorkerException($response, true, ['database: failed'])),
            new RequestMapper(),
            new ResponseWriter(),
        );
        $recycled = false;

        $handler->handle(
            ['server' => ['request_method' => 'GET']],
            '',
            $adapter,
            static function () use (&$recycled): void {
                $recycled = true;
            },
        );

        self::assertSame(201, $adapter->statusCode);
        self::assertSame('saved', $adapter->body);
        self::assertTrue($recycled);
    }

    public function testUnrestoredBuffersDiscardResponseAndSend500BeforeRecycle(): void
    {
        LogRecorder::reset();
        $adapter = new HandlerResponseAdapter();
        $response = new WorkerResponse(200, 'OK', [], [new WorkerCookie('sid', 'secret')], 'possibly-corrupt');
        $handler = new SwooleRequestHandler(
            new HandlerRuntime(
                new DirtyWorkerException($response, false, ['drain: output buffers were not restored']),
            ),
            new RequestMapper(),
            new ResponseWriter(),
        );
        $recycled = false;

        $handler->handle(
            [],
            '',
            $adapter,
            static function () use (&$recycled): void {
                $recycled = true;
            },
        );

        self::assertSame(500, $adapter->statusCode);
        self::assertSame('Internal Server Error', $adapter->body);
        self::assertSame([], $adapter->cookies);
        self::assertTrue($recycled);
        self::assertSame([[
            'level' => 'error',
            'message' => 'Spectator worker is dirty; buffers restored: {buffersRestored}; cleanup errors: {errors}',
            'context' => ['buffersRestored' => 'no', 'errors' => 'drain: output buffers were not restored'],
        ]], LogRecorder::entries());
    }

    public function testUnexpectedThrowableReturns500AndRecycles(): void
    {
        $adapter = new HandlerResponseAdapter();
        $handler = new SwooleRequestHandler(
            new HandlerRuntime(new RuntimeException('runtime failed')),
            new RequestMapper(),
            new ResponseWriter(),
        );
        $recycled = false;

        $handler->handle(
            [],
            '',
            $adapter,
            static function () use (&$recycled): void {
                $recycled = true;
            },
        );

        self::assertSame(500, $adapter->statusCode);
        self::assertTrue($recycled);
    }
}

final class HandlerRuntime extends WorkerRuntime
{
    public function __construct(private WorkerResponse|Throwable $result)
    {
    }

    public function handle(WorkerRequest $request): WorkerResponse
    {
        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}

final class HandlerResponseAdapter implements ResponseAdapter
{
    public int $statusCode = 0;
    public string $body = '';
    /** @var list<WorkerCookie> */
    public array $cookies = [];
    public bool $ended = false;

    public function status(int $status, string $reason = ''): void
    {
        $this->statusCode = $status;
    }

    public function header(string $name, string $value): void
    {
    }

    public function cookie(WorkerCookie $cookie): void
    {
        $this->cookies[] = $cookie;
    }

    public function write(string $body): void
    {
        $this->body .= $body;
    }

    public function end(): void
    {
        $this->ended = true;
    }
}
