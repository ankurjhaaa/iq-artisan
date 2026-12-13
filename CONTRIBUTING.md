# Contributing to IQ Artisan

Thank you for considering contributing to IQ Artisan!

## Core Principles

All contributions must preserve the recovery-first architecture:

- Zero database tables or migrations for package functionality.
- Zero dependency on Laravel sessions, host auth, or the default cache store.
- Zero frontend build tools or external CDN assets.
- Never weaken the permanent command blocklist or allowlist defaults.

## Local Development

```bash
composer install
vendor/bin/phpunit
composer validate --strict
```

## Pull Requests

1. Ensure all existing tests pass and add tests for new behavior or bug fixes.
2. Update `architecture.md` if architectural decisions change.
3. Keep changes focused and free of unrelated refactoring.

