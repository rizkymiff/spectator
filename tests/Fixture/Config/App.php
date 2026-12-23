<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class App extends BaseConfig
{
    public string $baseURL = 'http://localhost/';
    /** @var list<string> */
    public array $allowedHostnames = [];
    public string $indexPage = '';
    public string $uriProtocol = 'REQUEST_URI';
    public string $permittedURIChars = 'a-z 0-9~%.:_\\-';
    public string $defaultLocale = 'en';
    /** @var list<string> */
    public array $supportedLocales = ['en'];
    public bool $negotiateLocale = false;
    public string $appTimezone = 'UTC';
    public string $charset = 'UTF-8';
    public bool $forceGlobalSecureRequests = false;
    /** @var array<string, string> */
    public array $proxyIPs = [];
    public bool $CSPEnabled = false;
}
