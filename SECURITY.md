# Security Policy

## Threat Model

IQ Artisan is a **highly privileged developer and recovery utility**. Anyone who possesses `IQ_ARTISAN_PASSWORD` or an active bearer token can execute any command in `allowed_commands` under the PHP worker's OS permissions.

A password and blocklist alone do not make arbitrary custom command execution safe; treat `IQ_ARTISAN_PASSWORD` with the same sensitivity as an `APP_KEY` or SSH credential.

## Security Controls

- **Timing-safe password verification:** Uses `hash_equals()` with a minimum length policy (default `16` characters) and rejects known placeholder passwords.
- **Stateless ephemeral bearer tokens:** 256-bit random tokens (`random_bytes(32)`). Only SHA-256 hashes are stored on disk under `storage/framework/iq-artisan/tokens/` with `0600` permissions.
- **Short lifetimes & rotation:** Default 60-minute absolute TTL and 15-minute idle timeout. Changing `IQ_ARTISAN_PASSWORD` immediately invalidates all existing tokens via HMAC password fingerprinting.
- **Browser lifecycle:** Tokens are stored only in closure-scoped JavaScript memory (`let accessToken = null`), never in `localStorage`, `sessionStorage`, `IndexedDB`, or cookies. Refreshing, closing, or navigating away discards the frontend token. Note that a manually copied bearer token remains valid on the server until explicitly revoked via Lock/Logout or expiration.
- **Same-origin & stateless request protection:** No permissive CORS headers, strict `Origin`/`Referer` validation on `POST` requests, `Content-Type: application/json` enforcement, CSP with per-request nonces, `X-Frame-Options: DENY`, and `Cache-Control: no-store`.
- **HTTPS & IP allowlist:** HTTPS is enforced in production by default (`security.require_https_in_production`). Reverse proxies must be configured via Laravel's `TrustProxies` middleware so scheme and client IP are accurate.
- **Independent rate limiting:** Brute-force and execution rate limits are stored in `storage/framework/iq-artisan/rate-limits/` using `flock()` and cannot be reset by `cache:clear`.
- **Command allowlist & permanent blocklist:** Canonical command names are resolved via Symfony Console before policy evaluation, preventing alias and abbreviation bypasses. Shell operators, multiline input, and `--env` overrides are rejected.
- **Output handling:** ANSI sequences and control characters are stripped and output is rendered via `textContent` (never `innerHTML`). However, arbitrary Artisan command output cannot be guaranteed free of secrets if a command intentionally prints sensitive values.

## Production Recommendations

1. Keep `IQ_ARTISAN_ENABLED=false` in production when not actively performing recovery, and refresh `config:cache` after toggling.
2. Use a unique, randomly generated password of 24+ characters.
3. Restrict access with `security.allowed_ips` when operating from static office/VPN IPs.
4. Keep `security.require_https_in_production` set to `true`.

## Reporting a Vulnerability

Please do not open public GitHub issues for security vulnerabilities. Report security issues privately to the maintainer via https://tymiqly.com with details to reproduce the issue.

