<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Superglobals;
use Config\App;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Bridge\RequestBridge;
use RizkyMiff\Spectator\Runtime\WorkerRequest;

final class RequestBridgeTest extends TestCase
{
    public function testMirrorsRequestToNativeGlobalsAndRestoresPreviousState(): void
    {
        $previousServices = [
            'request' => Services::has('request') ? Services::get('request') : null,
            'uri' => Services::has('uri') ? Services::get('uri') : null,
            'superglobals' => Services::has('superglobals') ? Services::get('superglobals') : null,
        ];
        $baseline = [
            'server' => $_SERVER,
            'get' => $_GET,
            'post' => $_POST,
            'cookie' => $_COOKIE,
            'files' => $_FILES,
            'request' => $_REQUEST,
        ];
        $previousUri = new URI('http://localhost/previous');
        Services::override('request', new IncomingRequest(config(App::class), $previousUri, '', new UserAgent()));
        Services::override('uri', $previousUri);
        $superglobals = new Superglobals(
            $baseline['server'],
            $baseline['get'],
            $baseline['post'],
            $baseline['cookie'],
            $baseline['files'],
            $baseline['request'],
        );
        Services::injectMock('superglobals', $superglobals);
        $bridge = new RequestBridge();

        try {
            $incoming = $bridge->build(new WorkerRequest(
                'POST',
                '/items',
                '1.1',
                ['x-test' => 'yes', 'content-type' => 'application/json', 'content-length' => '7'],
                [123 => 'numeric-key', 'page' => '2'],
                ['sid' => 'abc'],
                ['REMOTE_ADDR' => '203.0.113.9'],
                'payload',
                ['name' => 'Ada'],
                [],
            ));

            $requestService = service('request');
            self::assertInstanceOf(IncomingRequest::class, $requestService);
            self::assertSame($incoming, $requestService);
            self::assertSame($incoming->getUri(), service('uri'));
            self::assertSame('payload', $requestService->getBody());
            self::assertSame('7', $requestService->getHeaderLine('content-length'));
            self::assertSame('POST', $_SERVER['REQUEST_METHOD']);
            self::assertSame('/items?123=numeric-key&page=2', $_SERVER['REQUEST_URI']);
            self::assertSame('123=numeric-key&page=2', $_SERVER['QUERY_STRING']);
            self::assertSame('123=numeric-key&page=2', $incoming->getUri()->getQuery());
            self::assertSame('yes', $_SERVER['HTTP_X_TEST']);
            self::assertSame('numeric-key', $_GET[123]);
            self::assertSame('Ada', $_POST['name']);
            self::assertSame('abc', $_COOKIE['sid']);
            self::assertSame('payload', $incoming->getBody());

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

            if ($previousServices['request'] === null) {
                Services::resetSingle('request');
            } else {
                Services::override('request', $previousServices['request']);
            }

            if ($previousServices['uri'] === null) {
                Services::resetSingle('uri');
            } else {
                Services::override('uri', $previousServices['uri']);
            }

            if ($previousServices['superglobals'] === null) {
                Services::resetSingle('superglobals');
            } else {
                Services::override('superglobals', $previousServices['superglobals']);
            }
        }
    }
}
