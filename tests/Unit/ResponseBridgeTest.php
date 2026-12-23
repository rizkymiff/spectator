<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\Cookie\CookieInterface;
use CodeIgniter\HTTP\Header;
use CodeIgniter\HTTP\ResponseInterface;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Bridge\ResponseBridge;

final class ResponseBridgeTest extends TestCase
{
    public function testDoesNotDuplicateBodyWhenItMatchesCapturedOutput(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('headers')->willReturn([]);
        $response->method('getCookies')->willReturn([]);
        $response->method('getStatusCode')->willReturn(500);
        $response->method('getReasonPhrase')->willReturn('Internal Server Error');
        $response->method('getBody')->willReturn('{"title":"Server Error"}');

        $worker = (new ResponseBridge())->build($response, '{"title":"Server Error"}');

        self::assertSame('{"title":"Server Error"}', $worker->body);
    }

    public function testCopiesResponseMetadataCookiesAndBinaryBody(): void
    {
        $header = $this->createMock(Header::class);
        $header->method('getValue')->willReturn('application/octet-stream');
        $cookie = $this->createMock(CookieInterface::class);
        $cookie->method('getName')->willReturn('sid');
        $cookie->method('getPrefixedName')->willReturn('ci_sid');
        $cookie->method('getValue')->willReturn('abc');
        $cookie->method('getExpiresTimestamp')->willReturn(99);
        $cookie->method('getPath')->willReturn('/');
        $cookie->method('getDomain')->willReturn('example.test');
        $cookie->method('isSecure')->willReturn(true);
        $cookie->method('isHTTPOnly')->willReturn(true);
        $cookie->method('isRaw')->willReturn(true);
        $cookie->method('getSameSite')->willReturn('Lax');
        $response = $this->createMock(ResponseInterface::class);
        $response->method('headers')->willReturn(['Content-Type' => $header]);
        $response->method('getCookies')->willReturn([$cookie]);
        $response->method('getStatusCode')->willReturn(206);
        $response->method('getReasonPhrase')->willReturn('Partial Content');
        $response->method('getBody')->willReturn("\x00binary\xFF");

        $worker = (new ResponseBridge())->build($response, 'prefix');

        self::assertSame(206, $worker->status);
        self::assertSame('application/octet-stream', $worker->headers['content-type']);
        self::assertSame('ci_sid', $worker->cookies[0]->name);
        self::assertSame('Lax', $worker->cookies[0]->sameSite);
        self::assertTrue($worker->cookies[0]->raw);
        self::assertSame("prefix\x00binary\xFF", $worker->body);
    }
}
