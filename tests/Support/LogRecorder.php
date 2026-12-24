<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Support;

final class LogRecorder
{
    /** @var list<array{level: string, message: string, context: array<string, mixed>}> */
    private static array $entries = [];

    /** @param array<string, mixed> $context */
    public static function record(string $level, string $message, array $context): void
    {
        self::$entries[] = compact('level', 'message', 'context');
    }

    /** @return list<array{level: string, message: string, context: array<string, mixed>}> */
    public static function entries(): array
    {
        return self::$entries;
    }

    public static function reset(): void
    {
        self::$entries = [];
    }
}
