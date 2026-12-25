<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Bridge;

use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use Config\App;
use RizkyMiff\Spectator\Runtime\WorkerRequest;

/** @internal */
final class RequestBridge
{
    /** @var array<string, array<array-key, mixed>> */
    private array $serviceGlobals = [];
    private bool $snapshotted = false;

    public function build(WorkerRequest $request): IncomingRequest
    {
        $this->snapshot();

        $server = $request->server;
        $queryString = http_build_query($request->query, '', '&', PHP_QUERY_RFC3986);
        $requestUri = $request->uri . ($queryString === '' ? '' : '?' . $queryString);

        $server['REQUEST_METHOD'] = strtoupper($request->method);
        $server['REQUEST_URI'] = $requestUri;
        $server['QUERY_STRING'] = $queryString;
        $server['SERVER_PROTOCOL'] = 'HTTP/' . $request->protocolVersion;

        foreach ($request->headers as $name => $value) {
            $key = strtoupper(str_replace('-', '_', $name));
            $server[$key === 'CONTENT_TYPE' || $key === 'CONTENT_LENGTH' ? $key : 'HTTP_' . $key] = $value;
        }

        if ($request->body !== '') {
            $server['CONTENT_LENGTH'] = (string) strlen($request->body);
        }

        $globals = Services::superglobals();
        $globals->setGlobalArray('server', $this->normalizeGlobal($server));
        $globals->setGlobalArray('get', $this->normalizeGlobal($request->query));
        $globals->setGlobalArray('post', $this->normalizeGlobal($request->post));
        $globals->setGlobalArray('cookie', $this->normalizeGlobal($request->cookies));
        $globals->setGlobalArray('files', $this->normalizeGlobal($request->files));
        $requestGlobals = array_merge($request->query, $request->post, $request->cookies);
        $globals->setGlobalArray('request', $this->normalizeGlobal($requestGlobals));

        $config = config(App::class);

        if (! $config instanceof App) {
            throw new \RuntimeException('CI4 returned an invalid application config.');
        }

        $scheme = is_string($server['REQUEST_SCHEME'] ?? null) ? $server['REQUEST_SCHEME'] : 'http';
        $host = is_string($server['HTTP_HOST'] ?? null) ? $server['HTTP_HOST'] : 'localhost';
        $uri = new URI($scheme . '://' . $host . $requestUri);

        $incoming = new IncomingRequest($config, $uri, $request->body, new UserAgent());
        $incoming->setMethod(strtoupper($request->method));
        $incoming->setProtocolVersion($request->protocolVersion);

        foreach ($request->headers as $name => $value) {
            $incoming->setHeader($name, $value);
        }

        $incoming->setGlobal('get', $request->query);
        $incoming->setGlobal('post', $request->post);
        $incoming->setGlobal('cookie', $request->cookies);
        $incoming->setGlobal('server', $server);

        Services::override('request', $incoming);
        Services::override('uri', $uri);

        return $incoming;
    }

    public function restore(): void
    {
        if (! $this->snapshotted) {
            return;
        }

        foreach (['server', 'get', 'post', 'cookie', 'files', 'request'] as $service) {
            $values = $this->serviceGlobals[$service] ?? [];
            Services::superglobals()->setGlobalArray($service, $this->normalizeGlobal($values));
        }

        $this->snapshotted = false;
    }

    private function snapshot(): void
    {
        if ($this->snapshotted) {
            return;
        }

        $globals = Services::superglobals();

        foreach (['server', 'get', 'post', 'cookie', 'files', 'request'] as $name) {
            $this->serviceGlobals[$name] = match ($name) {
                'server' => $globals->getServerArray(),
                'get' => $globals->getGetArray(),
                'post' => $globals->getPostArray(),
                'cookie' => $globals->getCookieArray(),
                'files' => $globals->getFilesArray(),
                default => $globals->getRequestArray(),
            };
        }

        $this->snapshotted = true;
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<string, array<array-key, mixed>|float|int|string>
     */
    private function normalizeGlobal(array $values): array
    {
        $normalized = [];

        foreach ($values as $key => $value) {
            $key = (string) $key;

            if (is_array($value) || is_int($value) || is_float($value) || is_string($value)) {
                $normalized[$key] = $value;
            } elseif (is_bool($value)) {
                $normalized[$key] = (int) $value;
            }
        }

        return $normalized;
    }
}
