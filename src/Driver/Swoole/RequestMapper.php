<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Driver\Swoole;

use RizkyMiff\Spectator\Runtime\WorkerRequest;

/** @internal */
final class RequestMapper
{
    /** @param array<string, mixed> $raw */
    public function map(array $raw, string $rawBody): WorkerRequest
    {
        $server = is_array($raw['server'] ?? null) ? $raw['server'] : [];
        $headers = [];

        foreach (is_array($raw['header'] ?? null) ? $raw['header'] : [] as $name => $value) {
            if (is_scalar($value)) {
                $headers[strtolower((string) $name)] = (string) $value;
            }
        }

        $rawUri = $server['request_uri'] ?? '/';
        $uri = is_string($rawUri) ? $rawUri : '/';
        $path = explode('?', $uri, 2)[0];

        if ($path === '' || $path[0] !== '/') {
            $path = '/' . $path;
        }

        $query = is_array($raw['get'] ?? null) ? $raw['get'] : [];

        if ($query === [] && is_string($server['query_string'] ?? null)) {
            parse_str($server['query_string'], $query);
        }

        $cookies = is_array($raw['cookie'] ?? null) ? $raw['cookie'] : [];

        if ($cookies === [] && isset($headers['cookie'])) {
            foreach (explode(';', $headers['cookie']) as $pair) {
                $parts = explode('=', trim($pair), 2);

                if (count($parts) === 2 && $parts[0] !== '') {
                    $cookies[$parts[0]] = urldecode($parts[1]);
                }
            }
        }

        $rawVersion = $server['server_protocol'] ?? 'HTTP/1.1';
        $version = is_string($rawVersion) ? $rawVersion : 'HTTP/1.1';
        $version = str_starts_with($version, 'HTTP/') ? substr($version, 5) : $version;

        if (! in_array($version, ['1.0', '1.1', '2.0', '3.0'], true)) {
            $version = '1.1';
        }

        $normalizedServer = [];

        foreach ($server as $key => $value) {
            if (is_scalar($value)) {
                $normalizedServer[strtoupper((string) $key)] = $value;
            }
        }

        foreach ($headers as $name => $value) {
            $key = strtoupper(str_replace('-', '_', $name));
            $normalizedServer[$key === 'CONTENT_TYPE' || $key === 'CONTENT_LENGTH' ? $key : 'HTTP_' . $key] = $value;
        }

        $normalizedCookies = [];

        foreach ($cookies as $name => $value) {
            if (is_scalar($value)) {
                $normalizedCookies[(string) $name] = (string) $value;
            }
        }

        $rawMethod = $server['request_method'] ?? 'GET';
        $method = is_string($rawMethod) ? $rawMethod : 'GET';

        return new WorkerRequest(
            strtoupper($method),
            $path,
            $version,
            $headers,
            $query,
            $normalizedCookies,
            $normalizedServer,
            $rawBody,
            is_array($raw['post'] ?? null) ? $raw['post'] : [],
            $this->normalizeFiles(is_array($raw['files'] ?? null) ? $raw['files'] : []),
        );
    }

    /**
     * @param array<string, mixed> $files
     * @return array<string, array{name: mixed, type: mixed, tmp_name: mixed, error: mixed, size: mixed}>
     */
    private function normalizeFiles(array $files): array
    {
        $result = [];

        foreach ($files as $name => $file) {
            if (! is_array($file)) {
                continue;
            }

            $normalized = $this->normalizeUploadNode($file);

            if ($normalized === null) {
                continue;
            }

            $result[(string) $name] = $normalized;
        }

        return $result;
    }

    /**
     * @param array<array-key, mixed> $fields
     * @return array{name: mixed, type: mixed, tmp_name: mixed, error: mixed, size: mixed}|null
     */
    private function normalizeUploadNode(array $fields): ?array
    {
        $names = ['name', 'type', 'tmp_name', 'error', 'size'];

        foreach ($names as $field) {
            if (! array_key_exists($field, $fields)) {
                return null;
            }
        }

        $isGroup = is_array($fields['name']);

        foreach ($names as $field) {
            if (is_array($fields[$field]) !== $isGroup) {
                return null;
            }
        }

        if (! $isGroup) {
            if (
                ! is_string($fields['name']) || ! is_string($fields['type']) || ! is_string($fields['tmp_name'])
                || ! is_int($fields['error']) || ! is_int($fields['size'])
            ) {
                return null;
            }

            return [
                'name' => $fields['name'],
                'type' => $fields['type'],
                'tmp_name' => $fields['tmp_name'],
                'error' => $fields['error'],
                'size' => $fields['size'],
            ];
        }

        $normalized = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
        $nameValues = $fields['name'];

        if (! is_array($nameValues)) {
            return null;
        }

        foreach ($nameValues as $key => $_) {
            $children = [];

            foreach ($names as $field) {
                $values = $fields[$field];

                if (! is_array($values) || ! array_key_exists($key, $values)) {
                    continue 2;
                }

                $children[$field] = $values[$key];
            }

            $child = $this->normalizeUploadNode($children);

            if ($child === null) {
                continue;
            }

            foreach ($names as $field) {
                $normalized[$field][$key] = $child[$field];
            }
        }

        return $normalized['name'] === [] ? null : $normalized;
    }
}
