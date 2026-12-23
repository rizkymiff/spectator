<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Bridge;

use CodeIgniter\HTTP\ResponseInterface;
use RizkyMiff\Spectator\Runtime\WorkerCookie;
use RizkyMiff\Spectator\Runtime\WorkerResponse;

/** @internal */
final class ResponseBridge
{
    public function build(ResponseInterface $response, string $capturedOutput = ''): WorkerResponse
    {
        $headers = [];
        foreach ($response->headers() as $name => $header) {
            $headers[strtolower((string) $name)] = implode(', ', $header->getValues());
        }
        $cookies = [];
        if (method_exists($response, 'getCookies')) {
            foreach ($response->getCookies() as $cookie) {
                $cookies[] = new WorkerCookie(
                    $cookie->getName(), $cookie->getValue(), $cookie->getExpiresTimestamp(),
                    $cookie->getPath(), $cookie->getDomain(), $cookie->isSecure(),
                    $cookie->isHTTPOnly(), (string) $cookie->getSameSite(),
                );
            }
        }
        return new WorkerResponse(
            $response->getStatusCode(),
            $response->getReasonPhrase(),
            $headers,
            $cookies,
            $capturedOutput . (string) $response->getBody(),
        );
    }
}
