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
    private string $contents = '';

    public function start(): void
    {
        if ($this->started) {
            return;
        }
        $this->baseline = ob_get_level();
        $this->started = true;
        ob_start(function (string $chunk): string {
            $this->contents .= $chunk;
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

        while (ob_get_level() > $this->baseline + 1) {
            $status = ob_get_status();
            if (($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE) {
                ob_end_flush();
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
        if (! (($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE)) {
            $this->restored = false;
            return $this->contents;
        }

        ob_end_flush();
        $this->restored = ! $this->popped && ob_get_level() === $this->baseline;
        return $this->contents;
    }

    public function restored(): bool
    {
        return $this->restored;
    }
}
