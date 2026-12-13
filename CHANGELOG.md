# Changelog

All notable changes to `tymiqly/iq-artisan` will be documented in this file.

## [1.0.0] - Unreleased

### Added
- Database-independent, session-independent, and default-cache-independent Laravel Artisan & Recovery Console.
- Independent file-based storage (`storage/framework/iq-artisan`) for hashed tokens, rate limits, execution locks, confirmation tokens, and audit logs.
- Ephemeral page-scoped bearer token authentication with absolute TTL, idle timeout, and password-change invalidation.
- Permanent destructive command blocklist, explicit allowlist, canonical command resolution, and per-command argument/option policies.
- Single-use, command-bound confirmation flow for state-changing commands.
- Opt-in recovery diagnostics for database connection and `sessions`, `cache`, and `jobs` tables.
- Lightweight single-page Blade + Vanilla CSS/JS UI with CSP nonces, quick commands, autocomplete, and command history.
- Comprehensive PHPUnit / Orchestra Testbench test suite and GitHub Actions CI matrix for Laravel 11, 12, and 13.

