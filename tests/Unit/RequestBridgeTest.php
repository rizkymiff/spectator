<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\Config\Services;
use CodeIgniter\Superglobals;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Bridge\RequestBridge;
use RizkyMiff\Spectator\Runtime\WorkerRequest;

final class RequestBridgeTest extends TestCase
{
    public function testMirrorsRequestToNativeGlobalsAndRestoresPreviousState(): void
    {
        $baseline = [
            'server' => $_SERVER,
            'get' => $_GET,
            'post' => $_POST,
            'cookie' => $_COOKIE,
            'files' => $_FILES,
            'request' => $_REQUEST,
        ];
        $superglobals = new Superglobals($baseline['server'], $baseline['get'], $baseline['post'], $baseline['cookie'], $baseline['files'], $baseline['request']);
        Services::injectMock('superglobals', $superglobals);
        $bridge = new RequestBridge();
        try {
            $incoming = $bridge->build(new WorkerRequest(
                'POST', '/items', '1.1', ['x-test' => 'yes'], [123 => 'numeric-key'], ['sid' => 'abc'], ['REMOTE_ADDR' => '203.0.113.9'], 'raw-body', ['name' => 'Ada'], [],
            ));

            self::assertSame('POST', $_SERVER['REQUEST_METHOD']);
            self::assertSame('yes', $_SERVER['HTTP_X_TEST']);
            self::assertSame('numeric-key', $_GET[123]);
            self::assertSame('Ada', $_POST['name']);
            self::assertSame('abc', $_COOKIE['sid']);
            self::assertSame('raw-body', $incoming->getBody());

            $_SERVER['third_party_change'] = 'dirty';
            $_GET['dirty'] = 'dirty';
            $bridge->restore();

            self::assertSame($baseline['server'], $_SERVER);
            self::assertSame($baseline['get'], $_GET);
            self::assertSame($baseline['post'], $_POST);
            self::assertSame($baseline['cookie'], $_COOKIE);
            self::assertSame($baseline['files'], $_FILES);
            self::assertSame($baseline['request'], $_REQUEST);
            self::assertSame($baseline['server'], $superglobals->getServerArray());
        } finally {
            $bridge->restore();
        }
    }
}
