<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RizkyMiff\Spectator\CLI\ConfigInstaller;
use Throwable;

/** @internal */
final class InstallCommand extends BaseCommand
{
    protected $group = 'Spectator';
    protected $name = 'spectator:install';
    protected $description = 'Install Spectator configuration.';
    protected $usage = 'spectator:install [--server=swoole|openswoole] [--force]';

    public function run(array $params): int
    {
        try {
            $server = (string) (CLI::getOption('server') ?? 'swoole');
            $force = CLI::getOption('force') !== null;
            $installed = (new ConfigInstaller())->install($server, APPPATH . 'Config/Spectator.php', $force);
            $message = $installed
                ? 'Spectator config installed.'
                : 'Spectator config already exists; use --force to replace it.';
            CLI::write($message);

            return 0;
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return 1;
        }
    }
}
