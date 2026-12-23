<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Config;

use CodeIgniter\Config\BaseConfig;

/** @internal */
class Spectator extends BaseConfig
{
    public string $server = 'swoole';
    public string $host = '127.0.0.1';
    public int $port = 8080;
    public int $workers = 4;
    public int $maxRequests = 1000;
    public string $pidFile = 'writable/spectator.pid';
}
