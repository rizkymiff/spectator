<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

use CodeIgniter\Config\Services;
use RizkyMiff\Spectator\Bridge\RequestBridge;
use RizkyMiff\Spectator\Runtime\WorkerRequest;

final class RequestBridgeTest extends FeatureTestCase
{
    public function testMapsRequestAndMirrorsServerQueryBodyAndHeaders(): void
    {
        $bridge = new RequestBridge();

        try {
            $incoming = $bridge->build(new WorkerRequest(
                'POST', '/items', '1.1',
                ['host' => 'example.test', 'content-type' => 'application/json', 'x-custom' => 'yes'],
                ['page' => '2'],
                ['sid' => 'abc'],
                ['REMOTE_ADDR' => '203.0.113.7'],
                '{"ok":true}',
            ));

            self::assertSame($incoming, service('request'));
            self::assertSame($incoming->getUri(), service('uri'));
            self::assertSame('POST', $incoming->getMethod());
            self::assertSame('2', $incoming->getGet('page'));
            self::assertSame('{"ok":true}', $incoming->getBody());
            self::assertSame('yes', $incoming->getHeaderLine('x-custom'));
            self::assertSame('/items?page=2', $_SERVER['REQUEST_URI']);
            self::assertSame('page=2', $_SERVER['QUERY_STRING']);
            self::assertSame('203.0.113.7', $_SERVER['REMOTE_ADDR']);
            self::assertSame(['page' => '2'], $_GET);
            self::assertSame(['sid' => 'abc'], $_COOKIE);
        } finally {
            $bridge->restore();
            Services::resetSingle('request');
            Services::resetSingle('uri');
        }
    }
}
