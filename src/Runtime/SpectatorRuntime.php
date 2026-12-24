<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

use Closure;
use CodeIgniter\Boot;
use CodeIgniter\CodeIgniter;
use Config\Paths;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\CLI\ServerPaths;
use RizkyMiff\Spectator\Driver\Swoole\SwooleRunner;
use RuntimeException;

/** @internal */
final class SpectatorRuntime
{
    /**
     * @param Closure(array<string, mixed>): CodeIgniter   $application
     * @param array<string, mixed>                         $context
     * @param Closure(string, string, int): object|null    $serverFactory
     */
    public function __construct(
        private RuntimeState $state,
        private Closure $application,
        private array $context = [],
        private ?Closure $serverFactory = null,
    ) {
    }

    public static function fromStateFile(string $stateFile): self
    {
        $state = RuntimeState::fromFile($stateFile);

        require_once $state->pathsFile;
        $paths = new Paths();
        ServerPaths::define($paths->appDirectory, $paths->testsDirectory);
        require_once $paths->systemDirectory . '/Boot.php';

        $application = static function (array $context): CodeIgniter {
            $paths = $context['paths'] ?? null;
            if (! $paths instanceof Paths) {
                throw new RuntimeException('Spectator application context is missing paths.');
            }

            return Boot::bootWorker($paths);
        };

        return new self($state, $application, ['paths' => $paths, 'state' => $state]);
    }

    public function getRunner(): RunnerInterface
    {
        $application = $this->application;
        $context     = $this->context;
        $boot        = static function () use ($application, $context): CodeIgniter {
            return $application($context);
        };

        return match ($this->state->server) {
            'swoole', 'openswoole' => new SwooleRunner($this->state, $boot, $this->serverFactory),
            default => throw new RuntimeException('Unsupported Spectator server: ' . $this->state->server),
        };
    }
}
