<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class App extends BaseConfig
{
    public string $baseURL = 'http://localhost/';
    public string $defaultLocale = 'en';
    /** @var list<string> */
    public array $supportedLocales = ['en'];
    public bool $negotiateLocale = false;
    public string $defaultTimezone = 'UTC';
    public string $proxyIPs = '';
}
