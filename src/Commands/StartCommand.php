<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RizkyMiff\Spectator\CLI\ProcessManager;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RuntimeException;
use Throwable;

/** @internal */
final class StartCommand extends BaseCommand
{
    protected $group = 'Spectator';
    protected $name = 'spectator:start';
    protected $description = 'Start the Spectator HTTP worker server.';
    protected $usage = 'spectator:start [--daemon] [--host=HOST] [--port=PORT] [--workers=N] [--max-requests=N]';

    public function run(array $params): int
    {
        try {
            $config = config(\Config\Spectator::class);

            if (! $config instanceof \Config\Spectator) {
                throw new RuntimeException('CI4 returned an invalid Spectator config.');
            }

            $state = RuntimeState::fromOptions(
                $config,
                ROOTPATH,
                APPPATH . 'Config/Paths.php',
                $this->optionString('host'),
                $this->optionInt('port'),
                $this->optionInt('workers'),
                $this->optionInt('max-requests'),
            );

            if (! extension_loaded($state->server)) {
                throw new RuntimeException('Install ext-' . $state->server . ' before starting Spectator.');
            }

            $directory = WRITEPATH . 'spectator';

            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException('Unable to create writable/spectator directory.');
            }

            $stateFile = $directory . DIRECTORY_SEPARATOR . 'runtime.json';
            $state->write($stateFile);
            $entryPoint = dirname(__DIR__, 2) . '/bin/spectator-swoole-server.php';
            $command = [PHP_BINARY, $entryPoint, $stateFile];
            $manager = new ProcessManager();

            if (CLI::getOption('daemon') !== null) {
                $manager->spawnDetached($command, ROOTPATH);
                $pid = $manager->waitForPidFile($state->pidFile, $entryPoint, $stateFile);

                if ($pid === null) {
                    throw new RuntimeException('Spectator server did not start before the timeout.');
                }

                CLI::write('Spectator is running with pid ' . $pid . '.');

                return 0;
            }

            return $manager->runForeground($command, ROOTPATH);
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return 1;
        }
    }

    private function optionString(string $name): ?string
    {
        $value = CLI::getOption($name);

        return $value === null ? null : (string) $value;
    }

    private function optionInt(string $name): ?int
    {
        $value = CLI::getOption($name);

        if ($value === null) {
            return null;
        }

        if (! ctype_digit((string) $value)) {
            throw new \InvalidArgumentException('--' . $name . ' must be a positive integer.');
        }

        return (int) $value;
    }
}
