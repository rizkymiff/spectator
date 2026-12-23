<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\Config as DatabaseConfig;

final class Database extends DatabaseConfig
{
    public string $defaultGroup = 'tests';

    /** @var array<string, array<string, mixed>> */
    public array $tests = [
        'DSN' => '',
        'hostname' => '',
        'username' => '',
        'password' => '',
        'database' => ':memory:',
        'DBDriver' => 'SQLite3',
        'DBPrefix' => '',
        'pConnect' => false,
        'DBDebug' => true,
        'charset' => 'utf8',
        'DBCollat' => 'utf8_general_ci',
        'swapPre' => '',
        'encrypt' => false,
        'compress' => false,
        'strictOn' => false,
        'failover' => [],
        'port' => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'dateFormat' => ['date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s', 'time' => 'H:i:s'],
    ];
}
