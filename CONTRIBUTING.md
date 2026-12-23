# Contributing to Spectator

Thanks for taking the time to contribute. Bug fixes, documentation improvements, and focused feature proposals are welcome.

## Before you start

- Check existing issues and pull requests to avoid duplicating work.
- For a substantial change, open an issue first to discuss its scope.
- For security vulnerabilities, follow [SECURITY.md](SECURITY.md). Do not report them in a public issue.
- Follow the expectations in [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).

## Development setup

Spectator requires PHP 8.2 or later and CodeIgniter 4.7 or later. Install the development dependencies with Composer:

```sh
composer install
```

The test suite and static analysis are available through Composer scripts:

```sh
composer test
composer analyse
composer validate --strict
```

CI runs these checks across PHP 8.2, 8.3, and 8.4, with the lowest and latest compatible CodeIgniter dependencies. If a change affects runtime behavior, include or update tests that cover the behavior and relevant failure cases.

## Making a change

- Keep changes focused and consistent with the existing package design and supported versions.
- Preserve the sequential worker model and request isolation guarantees described in the README.
- Avoid adding dependencies when PHP or existing dependencies provide a suitable solution.
- Update the README or other user-facing documentation when behavior or commands change.
- Add user-visible changes to the `Unreleased` section of [CHANGELOG.md](CHANGELOG.md). Internal changes that do not affect package users do not need a changelog entry.
- Use a concise, imperative commit subject that says what the change does. Add context in the commit body when the reason is not clear from the subject.
- Keep each commit focused on one logical change. Optional prefixes such as `fix:` or `docs:` are welcome, but Conventional Commits formatting is not required.
- Example subjects: `fix: preserve query parameter keys` and `docs: explain local test setup`.
- Do not include unrelated external profile references in commit messages. No sign-off is required.
- Do not include credentials, customer data, or other sensitive information in commits or issues.

## Pull requests

Open a pull request against the repository's default branch. In the description, explain the problem and the change, link related issues, and note compatibility or migration effects.

Before opening the PR:

1. Run `composer validate --strict`.
2. Run `composer analyse`.
3. Run `composer test`.
4. Update documentation for any user-visible changes.

If a command cannot run in your environment, say which one and why in the PR. CI must pass before a change is merged.

## Reporting bugs and proposing features

Use the GitHub issue forms for bug reports and feature requests. Include the package, PHP, CodeIgniter, and server driver versions when relevant. Keep reports reproducible and remove secrets or personal data from logs and examples.
