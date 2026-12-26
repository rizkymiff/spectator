<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Integration;

use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\CLI\RuntimeState;
use RizkyMiff\Spectator\Tests\Fixture\App;
use RuntimeException;

final class SwooleServerTest extends TestCase
{
    public function testServesSequentialRequestsAndRecyclesDirtyWorker(): void
    {
        if (! class_exists('OpenSwoole\\Http\\Server') && ! class_exists('Swoole\\Http\\Server')) {
            self::markTestSkipped('Install ext-openswoole or ext-swoole to run the server integration test.');
        }

        App::prepare();

        $server = class_exists('OpenSwoole\\Http\\Server') ? 'openswoole' : 'swoole';
        $port = $this->ephemeralPort();
        $runtimeDirectory = dirname(__DIR__) . '/Fixture/runtime/writable';

        if (! is_dir($runtimeDirectory) && ! mkdir($runtimeDirectory, 0775, true) && ! is_dir($runtimeDirectory)) {
            self::fail('Unable to create integration runtime directory.');
        }

        $pidFile = $runtimeDirectory . '/integration-' . getmypid() . '.pid';
        $stateFile = $runtimeDirectory . '/integration-' . getmypid() . '.json';
        $state = new RuntimeState(
            $server,
            '127.0.0.1',
            $port,
            1,
            20,
            $pidFile,
            dirname(__DIR__, 2),
            dirname(__DIR__) . '/Fixture/Config/Paths.php',
        );
        $state->write($stateFile);
        $logFile = $runtimeDirectory . '/integration-' . getmypid() . '.log';
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2) . '/bin/spectator-swoole-server.php', $stateFile],
            [0 => ['pipe', 'r'], 1 => ['file', $logFile, 'a'], 2 => ['file', $logFile, 'a']],
            $pipes,
            dirname(__DIR__, 2),
        );

        if (! is_resource($process)) {
            @unlink($stateFile);
            self::fail('Unable to start the Spectator server process.');
        }

        fclose($pipes[0]);

        try {
            $this->waitForServer('127.0.0.1', $port, $pidFile, $process, $logFile);

            self::assertSame('hello', $this->request($port, '/hello')['body']);
            $mutated = json_decode(
                $this->request($port, '/mutate')['body'],
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
            self::assertSame(1, $mutated['count']);
            $inspect = json_decode($this->request($port, '/inspect?leak=yes')['body'], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(1, $inspect['persistent']);
            self::assertNull($inspect['leaky']);
            self::assertNull($inspect['serverLeak']);
            self::assertSame('yes', $inspect['queryLeak']);
            self::assertSame('prefixbody', $this->request($port, '/output')['body']);

            $locked = $this->request($port, '/locked-buffer');
            self::assertSame(500, $locked['status']);
            self::assertSame('hello', $this->request($port, '/hello')['body']);
        } finally {
            $status = proc_get_status($process);

            if ($status['running']) {
                proc_terminate($process, defined('SIGTERM') ? SIGTERM : 15);
            }

            proc_close($process);
            @unlink($stateFile);
            @unlink($pidFile);
        }
    }

    private function ephemeralPort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);

        if ($socket === false) {
            throw new RuntimeException($errorMessage, $errorCode);
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        if (! is_string($address) || ! str_contains($address, ':')) {
            throw new RuntimeException('Unable to determine ephemeral server port.');
        }

        return (int) substr($address, strrpos($address, ':') + 1);
    }

    /** @return array{status: int, body: string} */
    private function request(int $port, string $path): array
    {
        $socket = stream_socket_client('tcp://127.0.0.1:' . $port, $errorCode, $errorMessage, 2);

        if ($socket === false) {
            throw new RuntimeException('Unable to connect to integration server: ' . $errorMessage, $errorCode);
        }

        stream_set_timeout($socket, 3);
        fwrite($socket, "GET " . $path . " HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n");
        $response = stream_get_contents($socket);
        fclose($socket);

        if (! is_string($response) || ! preg_match('/^HTTP\/\S+ (\d+)/', $response, $matches)) {
            throw new RuntimeException('Malformed HTTP response from integration server.');
        }

        [$head, $body] = array_pad(explode("\r\n\r\n", $response, 2), 2, '');

        if (stripos($head, 'Transfer-Encoding: chunked') !== false) {
            $body = $this->decodeChunks($body);
        }

        return ['status' => (int) $matches[1], 'body' => $body];
    }

    private function decodeChunks(string $body): string
    {
        $decoded = '';

        while (($lineEnd = strpos($body, "\r\n")) !== false) {
            $size = hexdec(explode(';', substr($body, 0, $lineEnd), 2)[0]);
            $body = substr($body, $lineEnd + 2);

            if ($size === 0 || strlen($body) < $size + 2) {
                break;
            }

            $decoded .= substr($body, 0, $size);
            $body = substr($body, $size + 2);
        }

        return $decoded;
    }

    /** @param resource $process */
    private function waitForServer(string $host, int $port, string $pidFile, $process, string $logFile): void
    {
        $deadline = microtime(true) + 8;
        do {
            if (is_file($pidFile)) {
                $socket = @stream_socket_client('tcp://' . $host . ':' . $port, $errorCode, $errorMessage, 0.2);

                if ($socket !== false) {
                    fclose($socket);

                    return;
                }
            }

            if (! proc_get_status($process)['running']) {
                throw new RuntimeException(
                    'Server process exited during startup: ' . (string) @file_get_contents($logFile),
                );
            }

            usleep(50_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException(
            'Timed out waiting for Spectator server startup: ' . (string) @file_get_contents($logFile),
        );
    }
}
