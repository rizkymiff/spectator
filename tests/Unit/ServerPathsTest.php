<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\ServerPaths;

final class ServerPathsTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDefinesFrameworkPathsFromTheApplicationPaths(): void
    {
        $root = sys_get_temp_dir() . '/spectator-paths-' . bin2hex(random_bytes(6));
        mkdir($root . '/app', 0775, true);
        mkdir($root . '/tests', 0775, true);

        try {
            ServerPaths::define($root . '/app', $root . '/tests');

            self::assertSame($root . '/public' . DIRECTORY_SEPARATOR, FCPATH);
            self::assertSame($root . '/tests/_support' . DIRECTORY_SEPARATOR, SUPPORTPATH);
        } finally {
            rmdir($root . '/app');
            rmdir($root . '/tests');
            rmdir($root);
        }
    }
}
