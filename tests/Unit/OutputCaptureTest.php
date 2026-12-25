<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Runtime\OutputCapture;

final class OutputCaptureTest extends TestCase
{
    public function testCapturesNestedOutputAndRestoresTheOriginalBufferLevel(): void
    {
        $baseline = ob_get_level();
        $capture = new OutputCapture();
        $capture->start();
        echo 'a';
        ob_start();
        echo 'b';

        self::assertSame('ab', $capture->drain());
        self::assertSame($baseline, ob_get_level());
        self::assertTrue($capture->restored());
    }

    public function testAppPoppingCaptureAndStartingReplacementRemainsDirty(): void
    {
        $baseline = ob_get_level();
        $capture = new OutputCapture();
        $capture->start();
        echo 'secret';
        ob_end_clean();
        ob_start();
        echo 'replacement';

        $capture->drain();

        self::assertFalse($capture->restored());
        self::assertSame($baseline, ob_get_level());
    }

    public function testCiDefaultPreSystemBufferResetDoesNotMarkCaptureDirty(): void
    {
        $baseline = ob_get_level();
        $capture = new OutputCapture();
        $capture->start();
        echo 'before';

        // This is the output-buffer reset performed by CI4's default
        // Config\\Events.php pre_system listener outside testing.
        while (ob_get_level() > $baseline) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);
        echo 'after';

        self::assertSame('beforeafter', $capture->drain());
        self::assertSame($baseline, ob_get_level());
        self::assertTrue($capture->restored());
    }

    public function testDrainIsIdempotentAfterSuccessfulRestore(): void
    {
        $capture = new OutputCapture();
        $capture->start();
        echo "\x00\xFF";

        self::assertSame("\x00\xFF", $capture->drain());
        self::assertSame("\x00\xFF", $capture->drain());
        self::assertTrue($capture->restored());
    }
}
