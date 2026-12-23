<?php

declare(strict_types=1);

namespace Config;

final class Paths
{
    public string $systemDirectory = __DIR__ . '/../../../vendor/codeigniter4/framework/system';
    public string $appDirectory = __DIR__ . '/../runtime/app';
    public string $writableDirectory = __DIR__ . '/../runtime/writable';
    public string $testsDirectory = __DIR__ . '/../../';
    public string $viewDirectory = __DIR__ . '/../runtime/app/Views';
    public string $envDirectory = __DIR__ . '/../runtime';
}
