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
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, $cwd);
        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start detached Spectator server process.');
        }
        $status = proc_get_status($process);
        return (int) ($status['pid'] ?? 0);
    }

    public function readPid(string $pidFile): ?int
    {
        $value = is_file($pidFile) ? trim((string) file_get_contents($pidFile)) : '';
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    public function isRunning(int $pid): bool
    {
        if (! function_exists('posix_kill')) {
            throw new RuntimeException('The ext-posix extension is required for process lifecycle commands.');
        }
        if (@posix_kill($pid, 0)) {
            return true;
        }
        return function_exists('posix_get_last_error') && posix_get_last_error() === (defined('POSIX_EPERM') ? POSIX_EPERM : 1);
    }

    public function signal(int $pid, int $signal): bool
    {
        if (! function_exists('posix_kill')) {
            throw new RuntimeException('The ext-posix extension is required for process lifecycle commands.');
        }
        return posix_kill($pid, $signal);
    }

    public function waitForPidFile(string $pidFile, int $timeoutMs = 5000): ?int
    {
        $deadline = microtime(true) + ($timeoutMs / 1000);
        do {
            $pid = $this->readPid($pidFile);
            if ($pid !== null && $this->isRunning($pid)) {
                return $pid;
            }
            usleep(50_000);
        } while (microtime(true) < $deadline);
        return null;
    }
}
