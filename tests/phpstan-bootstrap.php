<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

foreach (['APPPATH', 'ROOTPATH', 'WRITEPATH'] as $constant) {
    if (! defined($constant)) {
        define($constant, dirname(__DIR__) . DIRECTORY_SEPARATOR);
    }
}

if (! function_exists('config')) {
    function config(string $name): object
    {
        return new $name();
    }
}
