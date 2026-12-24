<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Driver\Swoole\NativeResponseAdapter;
use RizkyMiff\Spectator\Runtime\WorkerCookie;

final class NativeResponseAdapterTest extends TestCase
{
    public function testForwardsResponseOperationsAndCookieAttributes(): void
    {
        $native = new FakeNativeResponse();
        $adapter = new NativeResponseAdapter($native);
        $adapter->status(202, 'Accepted');
        $adapter->header('x-test', 'yes');
        $adapter->cookie(new WorkerCookie('sid', 'abc', 10, '/', '', true, true, 'Lax', true));
        $adapter->write('body');
        $adapter->end();

        self::assertSame(202, $native->statusCode);
        self::assertSame(['x-test' => 'yes'], $native->headers);
        self::assertSame('Lax', $native->cookieArgs[7]);
        self::assertSame('rawcookie', $native->cookieMethod);
        self::assertSame('body', $native->body);
        self::assertTrue($native->ended);
    }
}

final class FakeNativeResponse
{
    public int $statusCode = 0;
    /** @var array<string, string> */
    public array $headers = [];
    /** @var list<mixed> */
    public array $cookieArgs = [];
    public string $body = '';
    public bool $ended = false;
    public string $cookieMethod = '';

    public function status(int $status, string $reason = ''): void
    {
        $this->statusCode = $status;
    }

    public function header(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }

    public function rawcookie(
        string $name,
        string $value,
        int $expires,
        string $path,
        string $domain,
        bool $secure,
        bool $httpOnly,
        string $sameSite,
    ): void {
        $this->cookieMethod = 'rawcookie';
        $this->cookieArgs = func_get_args();
    }

    public function cookie(
        string $name,
        string $value,
        int $expires,
        string $path,
        string $domain,
        bool $secure,
        bool $httpOnly,
        string $sameSite,
    ): void {
        $this->cookieMethod = 'cookie';
        $this->cookieArgs = func_get_args();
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
