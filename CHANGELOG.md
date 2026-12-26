# Changelog

All notable changes to Spectator are documented here. Entries are grouped by release; changes for the next release go under `Unreleased` until a version is published.

## [Unreleased]

## [1.0.1] - 2026-12-26

### Changed

- Internal: boot workers through `SpectatorRuntime` and run servers through `RunnerInterface`; public commands and configuration are unchanged.

### Fixed

- Clear `$_SESSION` and reset the session ID between worker requests so session state does not leak into the next request handled by the same worker.

## [1.0.0] - 2026-12-24

Initial release.

### Added

- Sequential Swoole and OpenSwoole worker runtime for CodeIgniter 4.7+ applications.
- `spectator:install`, `spectator:start`, `spectator:status`, `spectator:reload`, and `spectator:stop` commands with configurable server settings.
- Worker request isolation, cleanup, and recycling when request state cannot be safely restored.
- PHPUnit and PHPStan checks in CI across PHP 8.2–8.4 and lowest/latest compatible CodeIgniter dependencies.

### Fixed

- Fail closed when application code replaces the worker's output capture buffer.
- Check a process's server entrypoint and runtime-state path before treating its PID as Spectator or sending lifecycle signals.
- Override CI4's shared `request` and `uri` services with the worker request objects so service consumers receive the original body and headers.
- Define CI4's `FCPATH` and `SUPPORTPATH` constants in the plain-PHP worker entrypoint so exception rendering works in normal and testing environments.
- Avoid duplicating a response body when it is identical to output captured from the worker.
- Build `QUERY_STRING`, `REQUEST_URI`, and the CI4 URI query from each worker request's query values.
- Keep the PHPStan level 9 analysis job passing with typed CI4 config checks and a runtime-safe debug constant lookup.
- Add CI4 feature, command lifecycle, and real OpenSwoole integration coverage for worker state isolation and recycling.
- Preserve CI4 cookie prefixes and raw-cookie behavior through the response bridge.
- Fall back to server reload or shutdown when per-worker stop throws during recycling or boot failure.
- Validate nested Swoole upload fields recursively and drop malformed file leaves.
