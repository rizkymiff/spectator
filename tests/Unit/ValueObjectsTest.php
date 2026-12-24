<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Runtime\DirtyWorkerException;
use RizkyMiff\Spectator\Runtime\WorkerCookie;
use RizkyMiff\Spectator\Runtime\WorkerRequest;
use RizkyMiff\Spectator\Runtime\WorkerResponse;
use RuntimeException;

final class ValueObjectsTest extends TestCase
{
    public function testRequestRetainsRawBinaryBodyAndNormalizedMetadata(): void
    {
        $request = new WorkerRequest(
            'POST',
            '/items',
            '1.1',
            ['x-test' => 'yes'],
            ['page' => '2'],
            ['sid' => 'abc'],
            ['REMOTE_ADDR' => '127.0.0.1'],
            "\x00raw\xFF",
            ['name' => 'Ada'],
            [],
        );

        self::assertSame("\x00raw\xFF", $request->body);
        self::assertSame('POST', $request->method);
        self::assertSame(['page' => '2'], $request->query);
    }

    public function testDirtyWorkerExceptionCarriesResponseEligibilityAndCleanupErrors(): void
    {
        $response = new WorkerResponse(201, 'Created', [], [], 'created');
        $cause = new RuntimeException('database cleanup failed');
        $exception = new DirtyWorkerException($response, true, ['database: failed'], $cause);

        self::assertSame($response, $exception->response);
        self::assertTrue($exception->buffersRestored);
        self::assertSame(['database: failed'], $exception->cleanupErrors);
        self::assertSame($cause, $exception->getPrevious());
    }

    public function testCookieKeepsSecurityAttributes(): void
    {
        $cookie = new WorkerCookie('sid', 'abc', 100, '/', 'example.test', true, true, 'Lax', true);

        self::assertSame('sid', $cookie->name);
        self::assertTrue($cookie->secure);
        self::assertTrue($cookie->httpOnly);
        self::assertSame('Lax', $cookie->sameSite);
        self::assertTrue($cookie->raw);
    }
}
