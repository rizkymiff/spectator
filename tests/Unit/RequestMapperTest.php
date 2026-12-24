<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Driver\Swoole\RequestMapper;

final class RequestMapperTest extends TestCase
{
    public function testMapsCompleteRequestAndPreservesBinaryBody(): void
    {
        $request = (new RequestMapper())->map([
            'server' => [
                'request_method' => 'POST',
                'request_uri' => '/items?page=2',
                'query_string' => 'page=2',
                'server_protocol' => 'HTTP/1.1',
                'remote_addr' => '203.0.113.7',
            ],
            'header' => ['X-Test' => 'ok'],
            'get' => ['page' => '2'],
            'post' => ['name' => 'Ada'],
            'cookie' => ['sid' => 'abc'],
            'files' => [
                'upload' => [
                    'name' => 'a.txt',
                    'type' => 'text/plain',
                    'tmp_name' => '/tmp/a',
                    'error' => 0,
                    'size' => 3,
                ],
            ],
        ], "\x00raw\xFF");

        self::assertSame('POST', $request->method);
        self::assertSame('/items', $request->uri);
        self::assertSame(['x-test' => 'ok'], $request->headers);
        self::assertSame(['page' => '2'], $request->query);
        self::assertSame('203.0.113.7', $request->server['REMOTE_ADDR']);
        self::assertSame("\x00raw\xFF", $request->body);
        self::assertSame('a.txt', $request->files['upload']['name']);
    }

    public function testMalformedSectionsUseSafeDefaultsAndCookieHeaderFallback(): void
    {
        $request = (new RequestMapper())->map([
            'server' => ['request_uri' => 'items?x=1', 'query_string' => 'x=1', 'server_protocol' => 'HTTP/9.9'],
            'header' => ['Cookie' => 'sid=abc; theme=dark'],
            'get' => null,
            'post' => 'bad',
            'files' => ['broken' => ['name' => 'x']],
        ], '');

        self::assertSame('GET', $request->method);
        self::assertSame('/items', $request->uri);
        self::assertSame('1.1', $request->protocolVersion);
        self::assertSame(['x' => '1'], $request->query);
        self::assertSame(['sid' => 'abc', 'theme' => 'dark'], $request->cookies);
        self::assertSame([], $request->post);
        self::assertSame([], $request->files);
    }

    public function testDropsMalformedLeavesFromNestedMultiFileUpload(): void
    {
        $request = (new RequestMapper())->map([
            'files' => [
                'upload' => [
                    'name' => [
                        'group' => [
                            'valid' => 'a.txt',
                            'malformed-shape' => ['nested.txt'],
                            'malformed-type' => 'c.txt',
                        ],
                    ],
                    'type' => [
                        'group' => [
                            'valid' => 'text/plain',
                            'malformed-shape' => 'text/plain',
                            'malformed-type' => 'text/plain',
                        ],
                    ],
                    'tmp_name' => [
                        'group' => [
                            'valid' => '/tmp/a',
                            'malformed-shape' => '/tmp/b',
                            'malformed-type' => '/tmp/c',
                        ],
                    ],
                    'error' => ['group' => ['valid' => 0, 'malformed-shape' => 0, 'malformed-type' => 0]],
                    'size' => ['group' => ['valid' => 3, 'malformed-shape' => 4, 'malformed-type' => '5']],
                ],
            ],
        ], '');

        self::assertSame([
            'upload' => [
                'name' => ['group' => ['valid' => 'a.txt']],
                'type' => ['group' => ['valid' => 'text/plain']],
                'tmp_name' => ['group' => ['valid' => '/tmp/a']],
                'error' => ['group' => ['valid' => 0]],
                'size' => ['group' => ['valid' => 3]],
            ],
        ], $request->files);
    }
}
