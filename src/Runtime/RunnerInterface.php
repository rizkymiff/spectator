<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Runtime;

/** @internal */
interface RunnerInterface
{
    public function run(): int;
}
