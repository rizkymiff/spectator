<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

/** @internal */
final class OutputCapture
{
    private int $baseline = 0;
    private bool $started = false;
    private bool $popped = false;
    private bool $restored = false;
    private bool $draining = false;
    private string $contents = '';

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        $this->baseline = ob_get_level();
        $this->started = true;
        ob_start(function (string $chunk, int $phase): string {
            $this->contents .= $chunk;

            if (($phase & PHP_OUTPUT_HANDLER_FINAL) !== 0 && ! $this->draining) {
                $this->popped = true;
            }

            return '';
        });
    }

    public function drain(): string
    {
        if ($this->restored) {
            return $this->contents;
        }

        if (! $this->started) {
            $this->restored = true;

            return $this->contents;
        }

        if ($this->popped) {
            // CI4's production pre_system listener replaces every buffer
            // with one pass-through closure after flushing the capture.
            if (ob_get_level() === $this->baseline + 1) {
                $status = ob_get_status();

                if (($status['name'] ?? null) === 'Closure::__invoke'
                    && ((($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE) !== 0)) {
                    $replacementOutput = @ob_get_clean();

                    if ($replacementOutput !== false && ob_get_level() === $this->baseline) {
                        $this->contents .= $replacementOutput;
                        $this->restored = true;

                        return $this->contents;
                    }
                }
            }

            while (ob_get_level() > $this->baseline) {
                $status = ob_get_status();

                if ((($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE) === 0) {
                    $this->restored = false;

                    return $this->contents;
                }

                $before = ob_get_level();
                @ob_end_clean();

                if (ob_get_level() >= $before) {
                    $this->restored = false;

                    return $this->contents;
                }
            }

            $this->restored = false;

            return $this->contents;
        }

        while (ob_get_level() > $this->baseline + 1) {
            $status = ob_get_status();

            if ((($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE) !== 0) {
                $before = ob_get_level();

                if (! @ob_end_flush() || ob_get_level() >= $before) {
                    $this->restored = false;

                    return $this->contents;
                }

                continue;
            }

            $this->restored = false;

            return $this->contents;
        }

        if (ob_get_level() <= $this->baseline) {
            $this->popped = true;
            $this->restored = false;

            return $this->contents;
        }

        $status = ob_get_status();

        if ((($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE) === 0) {
            $this->restored = false;

            return $this->contents;
        }

        $this->draining = true;
        $before = ob_get_level();
        $success = @ob_end_flush();
        $this->draining = false;

        if (! $success || ob_get_level() >= $before) {
            $this->restored = false;

            return $this->contents;
        }

        $this->restored = ob_get_level() === $this->baseline;

        return $this->contents;
    }

    public function restored(): bool
    {
        return $this->restored;
    }
}
