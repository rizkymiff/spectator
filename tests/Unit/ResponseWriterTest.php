<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Driver\Swoole\ResponseAdapter;
use RizkyMiff\Spectator\Driver\Swoole\ResponseWriter;
use RizkyMiff\Spectator\Runtime\WorkerCookie;
use RizkyMiff\Spectator\Runtime\WorkerResponse;

final class ResponseWriterTest extends TestCase
{
    public function testWritesStatusHeadersCookiesBodyAndEndInOrder(): void
    {
        $adapter = new RecordingResponseAdapter();
        $response = new WorkerResponse(
            201,
            'Created',
            ['content-type' => 'text/plain'],
            [new WorkerCookie('sid', 'abc')],
            "\x00body",
        );

        (new ResponseWriter())->write($adapter, $response);

        self::assertSame(['status', 'header', 'cookie', 'write', 'end'], array_column($adapter->calls, 0));
        self::assertSame("\x00body", $adapter->calls[3][1]);
    }
}

final class RecordingResponseAdapter implements ResponseAdapter
{
    /** @var list<array{string, mixed...}> */
    public array $calls = [];

    public function status(int $status, string $reason = ''): void
    {
        $this->calls[] = ['status', $status, $reason];
    }

    public function header(string $name, string $value): void
    {
        $this->calls[] = ['header', $name, $value];
    }

    public function cookie(WorkerCookie $cookie): void
    {
        $this->calls[] = ['cookie', $cookie->name, $cookie->value];
    }

    public function write(string $body): void
    {
        $this->calls[] = ['write', $body];
    }

    public function end(): void
    {
        $this->calls[] = ['end'];
    }
}
