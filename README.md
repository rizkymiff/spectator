![Spectator — sequential Swoole and OpenSwoole worker runtime for CodeIgniter 4.7+](.github/banner.svg)

[![CI](https://github.com/rizkymiff/spectator/actions/workflows/ci.yml/badge.svg)](https://github.com/rizkymiff/spectator/actions/workflows/ci.yml)
[![Packagist Version](https://img.shields.io/packagist/v/rizkymiff/spectator.svg)](https://packagist.org/packages/rizkymiff/spectator)
[![Packagist Downloads](https://img.shields.io/packagist/dt/rizkymiff/spectator.svg)](https://packagist.org/packages/rizkymiff/spectator)
[![PHP Version](https://img.shields.io/packagist/php-v/rizkymiff/spectator.svg)](https://packagist.org/packages/rizkymiff/spectator)
[![License](https://img.shields.io/packagist/l/rizkymiff/spectator.svg)](LICENSE)

# Spectator

Spectator runs CodeIgniter 4.7 applications on sequential Swoole or OpenSwoole workers. Each worker handles one request at a time and resets framework request state before it accepts another request.

## Requirements

- PHP 8.2 or later
- CodeIgniter 4.7 or later
- `ext-swoole` or `ext-openswoole`
- `ext-posix` for daemon startup and `spectator:stop`, `spectator:reload`, and `spectator:status`

## Install

```sh
composer require rizkymiff/spectator
php spark spectator:install --server=openswoole
```

Review `app/Config/Spectator.php`. Its settings are `server`, `host`, `port`, `workers`, `maxRequests`, and `pidFile`.

## Commands

```sh
php spark spectator:start [--daemon] [--host=127.0.0.1] [--port=8080] [--workers=4] [--max-requests=1000]
php spark spectator:status
php spark spectator:reload
php spark spectator:stop
```

`spectator:start` starts the package's plain PHP server entrypoint. The entrypoint boots CI4 once in worker mode, sets the web context, then maps each native request into CI4 and writes the returned response to the native server.

## Worker behavior

Workers are sequential. Spectator disables Swoole coroutine handling because CI4 services, events, locale, timezone, and request globals are process state. Scale concurrency with the worker count.

After a request, Spectator drains output buffers, closes active sessions, cleans database state, resets factories and services, removes configured event listeners, resets the debug toolbar, and optionally collects cycles using CI4's `Config\WorkerMode` settings.

If cleanup fails, the worker is marked dirty. Spectator sends the built response only when output buffers were restored, then recycles that worker. If buffers could not be restored or no response was built, it sends a 500 response before recycling. A fatal error or application-level `exit()`/`die()` terminates the worker and drops its in-flight connection; the server manager is expected to start a replacement.

RoadRunner support is planned for a future release. FrankenPHP worker mode is provided by CodeIgniter itself.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for development setup and pull request guidance. Community expectations are in [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md), and security reports should follow [SECURITY.md](SECURITY.md).

See [CHANGELOG.md](CHANGELOG.md) for notable package changes.
