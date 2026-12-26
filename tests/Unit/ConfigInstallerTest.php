<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\ConfigInstaller;

final class ConfigInstallerTest extends TestCase
{
    public function testDoesNotOverwriteExistingConfigUnlessForced(): void
    {
        $directory = sys_get_temp_dir() . '/spectator-config-' . uniqid('', true);
        mkdir($directory);
        $path = $directory . '/Spectator.php';
        file_put_contents($path, 'keep');

        try {
            $installer = new ConfigInstaller();
            self::assertFalse($installer->install('swoole', $path));
            self::assertSame('keep', file_get_contents($path));
            self::assertTrue($installer->install('openswoole', $path, true));
            self::assertStringContainsString(
                "public string \$server = 'openswoole';",
                (string) file_get_contents($path),
            );
        } finally {
            @unlink($path);
            @rmdir($directory);
        }
    }

    public function testRoadRunnerIsRejectedWithVersionHint(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ConfigInstaller())->install('roadrunner', sys_get_temp_dir() . '/Spectator.php');
    }
}
