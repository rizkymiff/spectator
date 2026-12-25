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
            $values = is_array($header) ? $header : [$header];
            $lines = [];

            foreach ($values as $value) {
                $headerValue = $value->getValue();

                foreach (is_array($headerValue) ? $headerValue : [$headerValue] as $line) {
                    if (is_scalar($line)) {
                        $lines[] = (string) $line;
                    }
                }
            }

            $headers[strtolower((string) $name)] = implode(', ', $lines);
        }

        $cookies = [];

        foreach ($response->getCookies() as $cookie) {
            $cookies[] = new WorkerCookie(
                $cookie->getPrefixedName(),
                $cookie->getValue(),
                $cookie->getExpiresTimestamp(),
                $cookie->getPath(),
                $cookie->getDomain(),
                $cookie->isSecure(),
                $cookie->isHTTPOnly(),
                (string) $cookie->getSameSite(),
                $cookie->isRaw(),
            );
        }

        $body = (string) $response->getBody();

        if ($capturedOutput !== '' && $capturedOutput !== $body) {
            $body = $capturedOutput . $body;
        }

        return new WorkerResponse(
            $response->getStatusCode(),
            $response->getReasonPhrase(),
            $headers,
            $cookies,
            $body,
        );
    }
}
