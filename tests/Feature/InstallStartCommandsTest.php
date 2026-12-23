<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

use CodeIgniter\CLI\CLI;
use RizkyMiff\Spectator\Commands\InstallCommand;
use RizkyMiff\Spectator\Commands\StartCommand;

final class InstallStartCommandsTest extends FeatureTestCase
{
    public function testInstallCreatesConfigAndDoesNotOverwriteIt(): void
    {
        $path = APPPATH . 'Config/Spectator.php';
        @unlink($path);
        $this->setOptions([]);

        try {
            self::assertSame(0, (new InstallCommand(service('logger'), service('commands')))->run([]));
            self::assertFileExists($path);
            $contents = file_get_contents($path);
            self::assertIsString($contents);
            self::assertStringContainsString("public string \$server = 'swoole';", $contents);
            self::assertSame(0, (new InstallCommand(service('logger'), service('commands')))->run([]));
            self::assertSame($contents, file_get_contents($path));
        } finally {
            @unlink($path);
            $this->setOptions([]);
        }
    }

    public function testStartReportsMissingSwooleExtensionWithoutWritingRuntimeState(): void
    {
        if (extension_loaded('swoole')) {
            self::markTestSkipped('The default Swoole driver is installed in this environment.');
        }

        $stateFile = WRITEPATH . 'spectator/runtime.json';
        @unlink($stateFile);
        $this->setOptions([]);

        try {
            self::assertSame(1, (new StartCommand(service('logger'), service('commands')))->run([]));
            self::assertFileDoesNotExist($stateFile);
        } finally {
            $this->setOptions([]);
        }
    }

    /** @param list<string> $options */
    private function setOptions(array $options): void
    {
        $_SERVER['argv'] = ['phpunit', ...$options];
        CLI::init();
    }
}
