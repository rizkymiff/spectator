<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

use CodeIgniter\CodeIgniter;
use CodeIgniter\Config\Factories;
use CodeIgniter\Config\Services;
use CodeIgniter\Database\Config as DatabaseConfig;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\ResponseInterface;
use Config\WorkerMode;
use RizkyMiff\Spectator\Bridge\RequestBridge;
use RizkyMiff\Spectator\Bridge\ResponseBridge;
use Throwable;

/** @internal */
class WorkerRuntime
{
    private WorkerMode $workerConfig;

    public function __construct(private CodeIgniter $app, ?WorkerMode $workerConfig = null)
    {
        $this->workerConfig = $workerConfig ?? $this->loadWorkerModeConfig();
    }

    public function handle(WorkerRequest $request): WorkerResponse
    {
        $bridge = new RequestBridge();
        $capture = new OutputCapture();
        $responseBridge = new ResponseBridge();
        $errors = [];
        $response = null;

        try {
            $capture->start();

            $this->reconnect();
            $this->app->resetForWorkerMode();
            $this->app->setContext('web');

            $incoming = $bridge->build($request);
            $this->app->setRequest($incoming);
            $result = $this->app->run(null, true);

            if ($result instanceof ResponseInterface) {
                $response = $responseBridge->build($result, $capture->drain());
            }
        } catch (Throwable $e) {
            $response = $this->renderFailure($e, $capture, $responseBridge, $errors);
        } finally {
            $this->cleanup($bridge, $capture, $errors);
        }

        if ($errors !== [] || $response === null) {
            if ($response === null && $errors === []) {
                $errors[] = 'request: CI4 did not return a response';
            }

            throw new DirtyWorkerException($response, $capture->restored(), $errors);
        }

        return $response;
    }

    protected function reconnect(): void
    {
        DatabaseConfig::reconnectForWorkerMode();
        Services::reconnectCacheForWorkerMode();
    }

    protected function renderException(Throwable $exception): ResponseInterface
    {
        Services::exceptions()->exceptionHandler($exception);

        return Services::response();
    }

    /**
     * @param list<string> $errors
     */
    private function cleanup(RequestBridge $bridge, OutputCapture $capture, array &$errors): void
    {
        foreach ($this->cleanupSteps($bridge, $capture) as $step => $cleanup) {
            try {
                $cleanup();
            } catch (Throwable $e) {
                $errors[] = $step . ': ' . $e->getMessage();
                log_message(
                    'error',
                    'Spectator cleanup step {step} failed: {message}',
                    ['step' => $step, 'message' => $e->getMessage()],
                );
            }
        }

        if (! $capture->restored()) {
            $errors[] = 'drain: output buffers were not restored';
        }
    }

    /**
     * @param list<string> $errors
     */
    private function renderFailure(
        Throwable $exception,
        OutputCapture $capture,
        ResponseBridge $responseBridge,
        array &$errors,
    ): ?WorkerResponse {
        try {
            return $responseBridge->build($this->renderException($exception), $capture->drain());
        } catch (Throwable $renderError) {
            $errors[] = 'exception-handler: ' . $renderError->getMessage();
            log_message(
                'error',
                'Spectator exception rendering failed: {message}',
                ['message' => $renderError->getMessage()],
            );

            return null;
        }
    }

    /** @return array<string, callable(): void> */
    protected function cleanupSteps(RequestBridge $bridge, OutputCapture $capture): array
    {
        $workerConfig = $this->workerConfig;

        return [
            'drain' => static function () use ($capture): void {
                $capture->drain();
            },
            'superglobals' => static function () use ($bridge): void {
                $bridge->restore();
            },
            'session' => static function (): void {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }

                unset($_SESSION);
                session_id('');
            },
            'database' => static function (): void {
                DatabaseConfig::cleanupForWorkerMode();
            },
            'factories' => static function (): void {
                Factories::reset();
            },
            'services' => static function () use ($workerConfig): void {
                Services::resetForWorkerMode($workerConfig);
            },
            'events' => static function () use ($workerConfig): void {
                $config = get_object_vars($workerConfig);
                $listeners = $config['resetEventListeners'] ?? [];

                if (! is_array($listeners) || $listeners === []) {
                    Events::cleanupForWorkerMode();

                    return;
                }

                // CI4 4.7.1+ accepts extra event names; 4.7.0 has no parameter.
                $cleanup = new \ReflectionMethod(Events::class, 'cleanupForWorkerMode');

                if ($cleanup->getNumberOfParameters() === 0) {
                    Events::cleanupForWorkerMode();

                    return;
                }

                $cleanup->invoke(null, $listeners);
            },
            'toolbar' => static function (): void {
                if (defined('CI_DEBUG') && (bool) constant('CI_DEBUG') && Services::has('toolbar')) {
                    Services::toolbar()->reset();
                }
            },
            'gc' => static function () use ($workerConfig): void {
                if ($workerConfig->forceGarbageCollection) {
                    gc_collect_cycles();
                }
            },
        ];
    }

    private function loadWorkerModeConfig(): WorkerMode
    {
        return new WorkerMode();
    }
}
