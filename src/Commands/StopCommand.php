<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RizkyMiff\Spectator\CLI\ProcessManager;
use Throwable;

/** @internal */
final class StopCommand extends BaseCommand
{
    protected $group = 'Spectator';
    protected $name = 'spectator:stop';
    protected $description = 'Stop the Spectator server.';

    public function run(array $params): int
    {
        try {
            $manager = new ProcessManager();
            $config = config(\Config\Spectator::class);

            if (! $config instanceof \Config\Spectator) {
                throw new \RuntimeException('CI4 returned an invalid Spectator config.');
            }

            $path = $config->pidFile;
            $pid = $manager->readPid(str_starts_with($path, '/') ? $path : ROOTPATH . $path);
            $entryPoint = dirname(__DIR__, 2) . '/bin/spectator-swoole-server.php';
            $stateFile = WRITEPATH . 'spectator/runtime.json';

            if ($pid === null || ! $manager->isRunning($pid, $entryPoint, $stateFile)) {
                @unlink(str_starts_with($path, '/') ? $path : ROOTPATH . $path);
                CLI::write('Spectator is not running.');

                return 0;
            }

            if (! $manager->signal($pid, defined('SIGTERM') ? SIGTERM : 15)) {
                throw new \RuntimeException('Unable to send SIGTERM to Spectator.');
            }

            CLI::write('Stopping Spectator (pid ' . $pid . ').');

            return 0;
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return 1;
        }
    }
}
