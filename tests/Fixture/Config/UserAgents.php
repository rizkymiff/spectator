<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class UserAgents extends BaseConfig
{
    /** @var array<string, string> */
    public array $platforms = [];
    /** @var array<string, string> */
    public array $browsers = [];
    /** @var array<string, string> */
    public array $mobiles = [];
    /** @var array<string, string> */
    public array $robots = [];
}
