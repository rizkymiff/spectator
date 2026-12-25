<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\CLI;

use RuntimeException;

/** @internal */
final class ProcessManager
{
    /** @param list<string> $command */
    public function runForeground(array $command, string $cwd): int
    {
        $process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $cwd);

        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start Spectator server process.');
        }

        return proc_close($process);
    }

    /** @param list<string> $command */
    public function spawnDetached(array $command, string $cwd): int
    {
        $process = proc_open(
            $command,
            [
                0 => ['file', '/dev/null', 'r'],
                1 => ['file', '/dev/null', 'w'],
                2 => ['file', '/dev/null', 'w'],
            ],
            $pipes,
            $cwd,
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start detached Spectator server process.');
        }

        $status = proc_get_status($process);

        return $status['pid'];
    }

    public function readPid(string $pidFile): ?int
    {
        $value = is_file($pidFile) ? trim((string) file_get_contents($pidFile)) : '';

        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    public function isRunning(int $pid, string $entryPoint, string $stateFile): bool
    {
        if (! function_exists('posix_kill')) {
            throw new RuntimeException('The ext-posix extension is required for process lifecycle commands.');
        }

        if (! $this->isSpectatorProcess($pid, $entryPoint, $stateFile)) {
            return false;
        }

        if (@posix_kill($pid, 0)) {
            return true;
        }

        return function_exists('posix_get_last_error')
            && posix_get_last_error() === (defined('POSIX_EPERM') ? POSIX_EPERM : 1);
    }

    public function signal(int $pid, int $signal): bool
    {
        if (! function_exists('posix_kill')) {
            throw new RuntimeException('The ext-posix extension is required for process lifecycle commands.');
        }

        return posix_kill($pid, $signal);
    }

    public function waitForPidFile(string $pidFile, string $entryPoint, string $stateFile, int $timeoutMs = 5000): ?int
    {
        $deadline = microtime(true) + ($timeoutMs / 1000);
        do {
            $pid = $this->readPid($pidFile);

            if ($pid !== null && $this->isRunning($pid, $entryPoint, $stateFile)) {
                return $pid;
            }

            usleep(50_000);
        } while (microtime(true) < $deadline);

        return null;
    }

    private function isSpectatorProcess(int $pid, string $entryPoint, string $stateFile): bool
    {
        $procFile = '/proc/' . $pid . '/cmdline';

        if (is_readable($procFile)) {
            $commandLine = file_get_contents($procFile);

            if ($commandLine === false) {
                return false;
            }

            $commandLine = str_replace("\0", ' ', trim($commandLine, "\0"));
        } else {
            $process = proc_open(
                ['ps', '-p', (string) $pid, '-o', 'command='],
                [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
                $pipes,
            );

            if (! is_resource($process)) {
                return false;
            }

            $commandLine = stream_get_contents($pipes[1]);
            fclose($pipes[1]);

            if (proc_close($process) !== 0 || $commandLine === false) {
                return false;
            }

            $commandLine = trim($commandLine);
        }

        return str_contains($commandLine, $entryPoint) && str_contains($commandLine, $stateFile);
    }
}
