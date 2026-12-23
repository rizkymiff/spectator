<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Bridge;

use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\Config\Services;
use Config\App;
use RizkyMiff\Spectator\Runtime\WorkerRequest;

/** @internal */
final class RequestBridge
{
    /** @var array<string, mixed> */
    private array $native = [];
    /** @var array<string, array> */
    private array $serviceGlobals = [];
    private bool $snapshotted = false;

    public function build(WorkerRequest $request): IncomingRequest
    {
        $this->snapshot();
        $server = $request->server;
        $server['REQUEST_METHOD'] = strtoupper($request->method);
        $server['REQUEST_URI'] = $request->uri;
        $server['SERVER_PROTOCOL'] = 'HTTP/' . $request->protocolVersion;
        foreach ($request->headers as $name => $value) {
            $key = strtoupper(str_replace('-', '_', $name));
            $server[$key === 'CONTENT_TYPE' || $key === 'CONTENT_LENGTH' ? $key : 'HTTP_' . $key] = $value;
        }
        if ($request->body !== '') {
            $server['CONTENT_LENGTH'] = (string) strlen($request->body);
        }
        $_SERVER = $server;
        $_GET = $request->query;
        $_POST = $request->post;
        $_COOKIE = $request->cookies;
        $_FILES = $request->files;
        $_REQUEST = array_merge($_GET, $_POST, $_COOKIE);

        $globals = Services::superglobals();
        $globals->setGlobalArray('server', $_SERVER);
        $globals->setGlobalArray('get', $_GET);
        $globals->setGlobalArray('post', $_POST);
        $globals->setGlobalArray('cookie', $_COOKIE);
        $globals->setGlobalArray('files', $_FILES);
        $globals->setGlobalArray('request', $_REQUEST);

        $config = config(App::class);
        $uri = new URI((string) ($server['REQUEST_SCHEME'] ?? 'http') . '://' . ($server['HTTP_HOST'] ?? 'localhost') . $request->uri);
        $incoming = new IncomingRequest($config, $uri, $request->body, Services::userAgent());
        $incoming->setMethod(strtoupper($request->method));
        $incoming->setProtocolVersion($request->protocolVersion);
        foreach ($request->headers as $name => $value) {
            $incoming->setHeader($name, $value);
        }
        $incoming->setGlobal('get', $request->query);
        $incoming->setGlobal('post', $request->post);
        $incoming->setGlobal('cookie', $request->cookies);
        $incoming->setGlobal('server', $server);
        return $incoming;
    }

    public function restore(): void
    {
        if (! $this->snapshotted) {
            return;
        }
        foreach (['SERVER' => 'server', 'GET' => 'get', 'POST' => 'post', 'COOKIE' => 'cookie', 'FILES' => 'files', 'REQUEST' => 'request'] as $native => $service) {
            $nativeValue = $this->native[$native] ?? [];
            $GLOBALS['_' . $native] = $nativeValue;
            Services::superglobals()->setGlobalArray($service, $this->serviceGlobals[$service] ?? []);
        }
        $this->snapshotted = false;
    }

    private function snapshot(): void
    {
        if ($this->snapshotted) {
            return;
        }
        foreach (['SERVER', 'GET', 'POST', 'COOKIE', 'FILES', 'REQUEST'] as $name) {
            $this->native[$name] = $GLOBALS['_' . $name] ?? [];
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
}
