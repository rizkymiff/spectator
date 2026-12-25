<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Fixture;

use CodeIgniter\Boot;
use CodeIgniter\CodeIgniter;
use Config\Paths;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class App
{
    private static ?CodeIgniter $app = null;

    public static function boot(): CodeIgniter
    {
        if (self::$app !== null) {
            return self::$app;
        }

        self::prepare();

        $runtime = __DIR__ . '/runtime';

        if (! defined('FCPATH')) {
            define('FCPATH', $runtime . '/public/');
        }

        if (! defined('SUPPORTPATH')) {
            define('SUPPORTPATH', __DIR__ . '/_support/');
        }

        $_SERVER['CI_ENVIRONMENT'] = 'testing';
        $_ENV['CI_ENVIRONMENT'] = 'testing';
        putenv('CI_ENVIRONMENT=testing');

        self::$app = Boot::bootWorker(new Paths());

        return self::$app;
    }

    public static function prepare(): void
    {
        $source = dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/app';
        $target = __DIR__ . '/runtime/app';

        if (! is_dir($source)) {
            throw new RuntimeException('CodeIgniter fixture app source is missing.');
        }

        self::copyDirectory($source, $target);

        if (! copy(__DIR__ . '/overlay/Config/Routes.php', $target . '/Config/Routes.php')) {
            throw new RuntimeException('Unable to install fixture routes.');
        }

        if (! copy(__DIR__ . '/Config/Services.php', $target . '/Config/Services.php')) {
            throw new RuntimeException('Unable to install fixture services.');
        }

        $runtime = __DIR__ . '/runtime';

        if (
            ! is_dir($runtime . '/writable')
            && ! mkdir($runtime . '/writable', 0775, true)
            && ! is_dir($runtime . '/writable')
        ) {
            throw new RuntimeException('Unable to create fixture writable directory.');
        }

        foreach (['cache', 'debugbar', 'logs', 'session', 'uploads'] as $directory) {
            $path = $runtime . '/writable/' . $directory;

            if (! is_dir($path) && ! mkdir($path, 0775, true) && ! is_dir($path)) {
                throw new RuntimeException('Unable to create fixture writable path: ' . $path);
            }
        }

        file_put_contents($runtime . '/.env', "CI_ENVIRONMENT=testing\n");
    }

    private static function copyDirectory(string $source, string $target): void
    {
        if (! is_dir($target) && ! mkdir($target, 0775, true) && ! is_dir($target)) {
            throw new RuntimeException('Unable to create fixture app directory.');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            if ($iterator->getSubPathName() === 'Config/Services.php') {
                continue;
            }

            $destination = $target . DIRECTORY_SEPARATOR . $iterator->getSubPathName();

            if ($item->isDir()) {
                if (! is_dir($destination)) {
                    mkdir($destination, 0775, true);
                }

                continue;
            }

            if (! is_file($destination) && ! copy($item->getPathname(), $destination)) {
                throw new RuntimeException('Unable to copy fixture app file: ' . $destination);
            }
        }
    }
}
