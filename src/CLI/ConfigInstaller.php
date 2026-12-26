<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\CLI;

use InvalidArgumentException;
use RuntimeException;

/** @internal */
final class ConfigInstaller
{
    public function install(string $server, string $path, bool $force = false): bool
    {
        if (! in_array($server, ['swoole', 'openswoole'], true)) {
            $message = $server === 'roadrunner'
                ? 'RoadRunner support is planned for a future release.'
                : 'Server must be swoole or openswoole.';

            throw new InvalidArgumentException($message);
        }

        if (is_file($path) && ! $force) {
            return false;
        }

        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create app config directory.');
        }

        $content = sprintf(
            <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Config;

            use RizkyMiff\Spectator\Config\Spectator as BaseSpectator;

            class Spectator extends BaseSpectator
            {
                public string $server = '%s';
            }

            PHP,
            $server,
        );

        if (file_put_contents($path, $content, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write app/Config/Spectator.php.');
        }

        return true;
    }
}
