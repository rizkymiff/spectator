<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RizkyMiff\Spectator\CLI\ProcessManager;
use Throwable;

/** @internal */
final class ReloadCommand extends BaseCommand
{
    protected $group = 'Spectator';
    protected $name = 'spectator:reload';
    protected $description = 'Gracefully reload Spectator workers.';

    public function run(array $params): int
    {
        try {
            $config = config(\Config\Spectator::class);

            if (! $config instanceof \Config\Spectator) {
                throw new \RuntimeException('CI4 returned an invalid Spectator config.');
            }

            $path = $config->pidFile;
            $path = str_starts_with($path, '/') ? $path : ROOTPATH . $path;
            $manager = new ProcessManager();
            $pid = $manager->readPid($path);
            $entryPoint = dirname(__DIR__, 2) . '/bin/spectator-swoole-server.php';
            $stateFile = WRITEPATH . 'spectator/runtime.json';

            if ($pid === null || ! $manager->isRunning($pid, $entryPoint, $stateFile)) {
                CLI::write('Spectator is not running.');

                return 1;
            }

            if (! $manager->signal($pid, defined('SIGUSR1') ? SIGUSR1 : 10)) {
                throw new \RuntimeException('Unable to send reload signal to Spectator.');
            }

            CLI::write('Reload signal sent to Spectator (pid ' . $pid . ').');

            return 0;
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return 1;
        }
    }
}
