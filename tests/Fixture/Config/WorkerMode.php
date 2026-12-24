<?php

declare(strict_types=1);

namespace Config;

final class WorkerMode
{
    /** @var list<string> */
    public array $persistentServices = [
        'autoloader',
        'locator',
        'exceptions',
        'commands',
        'codeigniter',
        'superglobals',
        'cache',
        'fixturepersistent',
    ];
    /** @var list<string> */
    public array $resetEventListeners = [];
    public bool $forceGarbageCollection = true;
}
