<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\CLI;

use RuntimeException;

/** @internal */
final class ServerPaths
{
    public static function define(string $appDirectory, string $testsDirectory): void
    {
        $appDirectory = rtrim($appDirectory, '/\\');
        $projectRoot = realpath(dirname($appDirectory));

        if ($projectRoot === false) {
            throw new RuntimeException('Unable to resolve the application project root.');
        }

        if (! defined('FCPATH')) {
            define('FCPATH', $projectRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
        }

        if (! defined('SUPPORTPATH')) {
            $supportDirectory = rtrim($testsDirectory, '/\\') . DIRECTORY_SEPARATOR . '_support' . DIRECTORY_SEPARATOR;
            define('SUPPORTPATH', $supportDirectory);
        }
    }
}
