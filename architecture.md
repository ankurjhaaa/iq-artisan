# IQ Artisan — Architecture

**Package:** `tymiqly/iq-artisan`  
**Namespace:** `Tymiqly\IqArtisan`  
**Version Target:** `v1.0.0`  
**License:** MIT  

---

## 1. Package Purpose

IQ Artisan is a lightweight, password-protected, database-independent Laravel Artisan & Recovery Console. It allows trusted developers and server administrators to run authorized Laravel Artisan commands from a browser without requiring SSH access, even when the host application's normal website is broken due to missing database tables, pending migrations, broken sessions, missing cache tables, or application authentication failures.

IQ Artisan is completely self-contained and independent of Tymiqly services.

---

## 2. Recovery-First Architecture

When a newly deployed or broken Laravel application is configured with:

```env
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

and migrations have not yet been executed (or tables like `sessions`, `cache`, `users`, or `jobs` are missing), normal `web` routes fail with SQL errors such as `SQLSTATE[42S02]: Base table or view not found: Table 'sessions' doesn't exist`.

IQ Artisan remains accessible because:
1. It **never** registers its routes in Laravel's `web` or `api` middleware groups.
2. It **never** starts a Laravel session (`StartSession` is never attached).
3. It **never** uses Laravel's default cache store (`Cache::store()` / `cache()`).
4. It **never** uses Laravel's `Auth` facade, guards, user providers, or database tables.
5. It **never** queries the database during service provider registration, boot, page rendering, authentication, token validation, command listing, or database-independent command execution.
6. Database diagnostics are strictly **opt-in** via an explicit user action (`GET /iq-artisan/status?check_db=1`).

---

## 3. Core Principles

- **Recovery-first:** Every request path required to unlock the console and run `migrate --force` is 100% free of database, session, and default cache dependencies.
- **Database-independent:** Zero package migrations, zero models, zero database tables.
- **Session-independent authentication:** Stateless, document-scoped bearer tokens stored in browser memory (`let accessToken = null`) and validated against server-side hashed token files.
- **Independent file-based storage:** Dedicated filesystem directory (`storage/framework/iq-artisan` by default) isolated from `php artisan cache:clear` and `php artisan optimize:clear`.
- **No frontend build process:** Pure Blade, Vanilla CSS, and Vanilla JavaScript with CSP nonces.
- **Secure by default:** Explicit command allowlist, permanent unremovable blocklist, strict argument/option policies, same-origin enforcement, independent rate limiting, concurrency locking, and timing-safe password verification.
- **Simple & maintainable:** No repository patterns, no unnecessary interfaces, no over-abstraction.

---

## 4. Technology Stack

- **PHP:** `^8.2` (PHP 8.2, 8.3, 8.4, 8.5 depending on Laravel version)
- **Laravel / Illuminate:** `^11.0 | ^12.0 | ^13.0`
- **Symfony Console:** `^7.0 | ^8.0` (for `StringInput` tokenization and command inspection)
- **Frontend:** Laravel Blade + Vanilla CSS + Vanilla JavaScript (Fetch API, no external CDNs, no build tools)
- **Testing:** Orchestra Testbench (`^9.0 | ^10.0 | ^11.0`) + PHPUnit

---

## 5. Directory Structure

```text
iq-artisan/
├── config/
│   └── iq-artisan.php
├── resources/
│   └── views/
│       ├── index.blade.php
│       └── partials/
│           ├── setup.blade.php
│           ├── authentication.blade.php
│           ├── console.blade.php
│           ├── styles.blade.php
│           └── scripts.blade.php
├── routes/
│   └── web.php
├── src/
│   ├── IqArtisanServiceProvider.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ArtisanController.php
│   │   │   └── AuthenticationController.php
│   │   └── Middleware/
│   │       ├── EnsurePackageEnabled.php
│   │       ├── EnsureSecureRequest.php
│   │       └── EnsureArtisanAccess.php
│   ├── Services/
│   │   ├── AuditLogger.php
│   │   ├── AuthenticationService.php
│   │   ├── CommandExecutor.php
│   │   ├── CommandPolicy.php
│   │   ├── DiagnosticsService.php
│   │   └── StorageManager.php
│   └── Support/
│       └── DefaultCommands.php
├── tests/
│   ├── TestCase.php
│   ├── Feature/
│   │   ├── ConfigurationTest.php
│   │   ├── AuthenticationTest.php
│   │   ├── AccessTokenTest.php
│   │   ├── RecoveryTest.php
│   │   ├── RequestSecurityTest.php
│   │   ├── CommandExecutionTest.php
│   │   └── CommandSecurityTest.php
│   └── Unit/
│       └── CommandPolicyTest.php
├── .github/
│   └── workflows/
│       └── tests.yml
├── architecture.md
├── composer.json
├── phpunit.xml
├── README.md
├── CHANGELOG.md
├── CONTRIBUTING.md
├── SECURITY.md
├── LICENSE
└── .gitignore
```

---

## 6. Service Provider Lifecycle

`Tymiqly\IqArtisan\IqArtisanServiceProvider`:
- **`register()`**:
  - Merges `config/iq-artisan.php` into `iq-artisan`.
  - Registers singletons for `StorageManager`, `AuditLogger`, `AuthenticationService`, `CommandPolicy`, `CommandExecutor`, and `DiagnosticsService`.
  - Performs **no** database queries, **no** cache calls, **no** session access, and **no** filesystem writes during `register()`.
- **`boot()`**:
  - Registers publishable config under tag `iq-artisan-config`.
  - Loads views under namespace `iq-artisan`.
  - Loads routes from `routes/web.php` using `loadRoutesFrom()` (compatible with `route:cache` because all routes point to invokable/named controller methods, with zero closures).
  - Performs **no** eager directory creation; `StorageManager` initializes directories lazily when first needed.

---

## 7. Configuration Structure

`config/iq-artisan.php` provides:
- `enabled` (`bool`, env `IQ_ARTISAN_ENABLED`, default `true`)
- `path` (`string`, env `IQ_ARTISAN_PATH`, default `'iq-artisan'`)
- `password` (`?string`, env `IQ_ARTISAN_PASSWORD`, default `null`)
- `authentication`:
  - `minimum_password_length` (`int`, default `16`)
  - `token_ttl_minutes` (`int`, default `60`)
  - `idle_timeout_minutes` (`int`, default `15`)
  - `max_attempts` (`int`, default `5`)
  - `decay_seconds` (`int`, default `60`)
- `storage.path` (`string`, default `storage_path('framework/iq-artisan')`)
- `allowed_commands` (`array` of canonical command names)
- `blocked_commands` (`array` of additional blocked command names)
- `confirmation_commands` (`array` of canonical command names requiring explicit confirmation)
- `command_policies` (`array` of per-command argument/option policies for default or custom commands)
- `quick_commands` (`array` of quick command strings shown in UI)
- `execution`:
  - `rate_limit` (`int`, max executions per minute per token/IP, default `15`)
  - `max_command_length` (`int`, default `1000`)
  - `max_output_length` (`int`, default `100000`)
  - `prevent_concurrent_execution` (`bool`, default `true`)
  - `lock_timeout_seconds` (`int`, default `300`)
- `security`:
  - `require_https_in_production` (`bool`, default `true`)
  - `allowed_ips` (`array`, default `[]`, supports exact IPs and CIDR ranges via `Symfony\Component\HttpFoundation\IpUtils`)
  - `max_request_bytes` (`int`, default `16384`)
- `logging`:
  - `enabled` (`bool`, default `true`)
  - `max_files` (`int`, default `14`)
  - `max_file_bytes` (`int`, default `5242880`)
- `ui`:
  - `title`, `description`, `show_quick_commands`, `show_environment`, `show_laravel_version`, `show_php_version`, `show_recovery_status`, `history_limit` (`30`)

---

## 8. Independent Middleware Architecture

Routes in `routes/web.php` are wrapped in:
1. `EnsurePackageEnabled`:
   - Checks `iq-artisan.enabled`. If falsy, aborts with `404` (so the endpoint reveals nothing when disabled).
   - Validates `iq-artisan.path` is a non-empty safe path segment.
2. `EnsureSecureRequest`:
   - Enforces HTTPS in production (`app()->isProduction()` and `iq-artisan.security.require_https_in_production` and `!$request->isSecure()` -> `403`).
   - Enforces optional IP allowlist (`allowed_ips` checked via `IpUtils::checkIp($request->ip(), $allowedIps)` -> `403`).
   - Rejects permissive CORS / cross-origin requests.
   - For state-changing requests (`POST`), requires:
     - `Content-Type: application/json` (returns `415` otherwise).
     - Request body size within `max_request_bytes` (returns `413` otherwise).
     - Strict same-origin validation: `Origin` header (or `Referer` fallback if `Origin` is absent, or rejected if both are missing/untrusted) must match the request's expected scheme + host (+ port) using trusted request host/scheme.
   - Attaches security headers to all responses:
     - `Cache-Control: no-store, no-cache, must-revalidate, private`
     - `Pragma: no-cache`
     - `X-Content-Type-Options: nosniff`
     - `X-Frame-Options: DENY`
     - `Referrer-Policy: no-referrer`
     - `Content-Security-Policy` with per-request cryptographic nonce for `<style>` and `<script>`, `default-src 'none'`, `connect-src 'self'`, `img-src 'self' data:`, `frame-ancestors 'none'`, `base-uri 'none'`, `form-action 'none'`.
3. `EnsureArtisanAccess` (only on protected routes: `logout`, `commands`, `execute`, `status`):
   - Extracts `Authorization: Bearer <token>` header.
   - Rejects cookie-based or query-string tokens.
   - Validates token via `AuthenticationService::validateToken($token)`.
   - Returns `401` JSON (`code: AUTHENTICATION_EXPIRED`) on missing, invalid, expired, idle-timed-out, or password-changed tokens.

**Global Middleware Limitation:** Laravel's global middleware (such as `PreventRequestsDuringMaintenance` or custom global middleware registered in `bootstrap/app.php`) runs before route middleware. Route-level isolation cannot bypass global middleware.

---

## 9. Independent Filesystem Storage

`StorageManager` manages `iq-artisan.storage.path` (default `storage/framework/iq-artisan`):

```text
storage/framework/iq-artisan/
├── secret.key          # 32-byte random HMAC key (mode 0600) for password fingerprinting
├── tokens/             # <sha256(token)>.json
├── rate-limits/        # <sha256(bucket)>.json
├── locks/              # execution.lock + confirmation-<sha256(id)>.json
└── logs/               # iq-artisan-YYYY-MM-DD.log
```

Key properties:
- Directories are created lazily with `0750` permissions; files are written with `0600` permissions using atomic write-to-temp + `rename()` or `flock(..., LOCK_EX)` read-modify-write.
- `secret.key` is generated on first use via `random_bytes(32)` so token password-fingerprints do not depend on `APP_KEY`.
- Opportunistic garbage collection cleans expired token files and expired rate-limit files.
- **Fail-closed:** If storage is not writable or locking fails, authentication, rate limiting, and command execution fail securely (never silently grant access).
- Isolated from `storage/framework/cache`, so `cache:clear` and `optimize:clear` do not affect IQ Artisan tokens, rate limits, or locks.

---

## 10. Password Authentication

`AuthenticationService`:
- Validates configured password:
  - Must be a non-empty string.
  - Length must be `>= iq-artisan.authentication.minimum_password_length` (default `16`).
  - Must not match known placeholder strings (e.g. `your-long-random-password`, `changeme`, `password`, `secret`, `iq-artisan`, `1234567890123456`).
- If invalid/missing, `isPasswordConfigured()` returns `false`, and `GET /iq-artisan` renders the **Setup Screen** instead of the **Authentication Screen**.
- Password verification uses `hash_equals($configuredPassword, $submittedPassword)` after validating both are strings.
- Never logs or returns the configured or submitted password.

---

## 11. Temporary Token Lifecycle

- **Generation:** `bin2hex(random_bytes(32))` (64 hex chars, 256-bit entropy).
- **Storage:** Only `hash('sha256', $token)` is used as the filename/identifier in `tokens/`.
- **Metadata:**
  - `id`: SHA-256 hash of token
  - `created_at`: Unix timestamp
  - `last_activity_at`: Unix timestamp
  - `expires_at`: `created_at + (token_ttl_minutes * 60)`
  - `password_fingerprint`: `hash_hmac('sha256', $configuredPassword, $storageSecretKey)`
- **Validation:**
  - File must exist and parse as valid JSON.
  - `now <= expires_at` (absolute TTL, default 60 min).
  - `(now - last_activity_at) <= (idle_timeout_minutes * 60)` (idle timeout, default 15 min).
  - `hash_equals($meta['password_fingerprint'], $currentFingerprint)` (invalidates all tokens immediately when `IQ_ARTISAN_PASSWORD` changes).
  - Updates `last_activity_at` atomically under `LOCK_EX` only if still valid (prevents concurrent race resurrecting expired tokens).
- **Revocation:** `POST /iq-artisan/logout` deletes the token file immediately.
- **Frontend:** Stored exclusively in a closure-scoped JS variable (`let accessToken = null`). Discarded on page refresh, tab close, `pagehide`, `pageshow` (bfcache), or Lock button.

---

## 12. Request Security

- Same-origin only; no permissive CORS headers (`Access-Control-Allow-Origin` is never emitted).
- `POST` requests require `Content-Type: application/json` and valid same-origin `Origin` (or `Referer` if `Origin` is omitted by same-origin client, rejected if missing/mismatched).
- `GET` requests never mutate state or execute commands.
- Protected endpoints require `Authorization: Bearer <token>`.
- HTTPS required in production by default.
- Optional IP/CIDR allowlist.
- CSP with per-request nonce (`base64_encode(random_bytes(16))`).

---

## 13. Rate Limiting

Implemented in `StorageManager::hitRateLimit()` using `flock(LOCK_EX)` on `rate-limits/<sha256(key)>.json`:
- **Authentication:**
  - Per-IP limit: `max_attempts` (default `5`) per `decay_seconds` (default `60`).
  - Global authentication abuse limit: `max_attempts * 4` per `decay_seconds` across all IPs to mitigate distributed brute force.
  - Cleared on successful authentication for that IP.
- **Command Execution:**
  - Per-token and per-IP limit: `execution.rate_limit` (default `15`) per `60` seconds.
- Returns HTTP `429` with `Retry-After` header and `retry_after` JSON field.
- Fail-closed if rate-limit storage cannot be read/locked.

---

## 14. Command Allowlist & 15. Permanent Blocklist

`DefaultCommands::blocked()` defines the permanent, unremovable blocklist (interactive shells, infinite daemons, secret-exposing commands, and maintenance lock-out):
- `db`, `tinker`, `serve`, `down`
- `key:generate`, `env:encrypt`, `env:decrypt`, `config:show`
- `queue:work`, `queue:listen`, `schedule:work`
- `horizon`, `reverb:start`, `octane:start`, `pail`

Destructive migration and seeding commands (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, `db:seed`) are **excluded from `allowed_commands` by default**, but can be explicitly opted into via `config/iq-artisan.php` when needed (with confirmation and option policies).

`CommandPolicy` resolves the **canonical registered command name** from Symfony Console (`Artisan::all()`) before any policy check:
1. Rejects shell operators (`;`, `&&`, `||`, `|`, `` ` ``, `$(`, `>`, `<`, `\n`, `\r`).
2. Tokenizes input with `Symfony\Component\Console\Input\StringInput` (handling quotes properly, no naive `explode(' ')`).
3. Resolves canonical command name (rejects unknown commands and ambiguous abbreviations; resolves aliases to canonical name so aliases/abbreviations cannot bypass the blocklist).
4. Checks permanent blocklist + `iq-artisan.blocked_commands`. **Blocklist always wins.**
5. Checks `iq-artisan.allowed_commands` (canonical name must be explicitly listed).

---

## 16. Argument and Option Policies

`CommandPolicy` validates every parsed argument and option against the command's registered `InputDefinition` AND an explicit per-command policy:
- Global Symfony options like `--env`, `--ansi`, `--no-ansi`, `-q`/`--quiet`, `-n`/`--no-interaction`, `-v`/`--verbose` are controlled: `--env` is **always rejected**; `--no-interaction` is forced internally.
- Default safe policies for built-in allowed commands:
  - `migrate`: allows `--force`, `--pretend`, `--step`, `--isolated`; **rejects** `--database`, `--path`, `--realpath`, `--schema-path`, `--seed`, `--seeder`.
  - `migrate:status`: allows `--pending`; **rejects** `--database`, `--path`, `--realpath`.
  - `route:list`: allows `--name`, `--path`, `--method`, `--except-vendor`, `--only-vendor`, `--sort`, `--reverse`.
  - `storage:link`: allows `--relative`, `--force`.
  - `queue:restart`: allows no user options.
  - `optimize`, `optimize:clear`, `cache:clear`, `config:clear`, `config:cache`, `route:clear`, `view:clear`, `view:cache`, `event:clear`, `event:cache`, `event:list`, `up`: no arbitrary path/driver/store overrides.
  - `help`: only allows a single positional command name that is itself allowed and not blocked.
  - `list`: allowed with no options (or filtered output in `CommandExecutor` so blocked/unapproved commands are not exposed).
  - `about`: allowed with `--only` restricted to safe sections (or no options), and `CommandExecutor` filters sensitive/environment-secret lines if any.
- Custom commands in `allowed_commands` without an entry in `command_policies` accept **zero** user-supplied arguments or options by default.

---

## 17. Command Execution Lifecycle

`CommandExecutor`:
1. Normalizes & validates input length (`<= max_command_length`).
2. Calls `CommandPolicy::authorize($rawCommand)` to get canonical command name + validated parameters array.
3. Checks if confirmation is required (`in_array($canonicalName, $confirmationCommands)` via `iq-artisan.confirmation_commands`):
   - If required and no valid `confirmation_token` is provided, returns a confirmation-required response (`409` or structured `requires_confirmation: true` with a short-lived, command-bound `confirmation_token` stored in `locks/`).
   - If `confirmation_token` is provided, verifies it matches the exact normalized command + token hash and consumes it (single-use, 120s TTL).
4. Acquires independent concurrency lock (`StorageManager::acquireExecutionLock()`) if `prevent_concurrent_execution` is true. Returns `409` if already locked.
5. Measures duration with `hrtime(true)`.
6. Forces non-interactive execution (`'--no-interaction' => true` / `$command->setApplication(...)` + `BufferedOutput` / `Artisan::call($canonicalName, $parameters)`).
7. Captures output, strips ANSI/control characters (preserving `\n` and `\t`), normalizes invalid UTF-8 (`mb_convert_encoding` / `iconv`), and truncates at `max_output_length` with `truncated: true`.
8. Catches `\Throwable` without exposing stack traces or credentials.
9. Logs safe audit entry via `AuditLogger`.
10. Releases concurrency lock in `finally`.

---

## 18. Confirmation Lifecycle

- Commands listed in `confirmation_commands` (e.g., `migrate`, `storage:link`, `queue:restart`, `optimize`, `optimize:clear`, `cache:clear`, `config:cache`, `route:cache`, `event:cache`, `up`) require explicit confirmation.
- Frontend shows a modal/dialog with the exact `php artisan <command>` string and Cancel / Execute buttons.
- Backend issues a short-lived (120s), single-use, command-bound `confirmation_token` stored in `StorageManager` when `confirmed` is not yet completed, and validates that the submitted `confirmation_token` matches the exact canonical command + parameters before executing.

---

## 19. Recovery Diagnostics

`DiagnosticsService`:
- **Passive mode (default on `GET /iq-artisan/status`):**
  - Returns Laravel version, PHP version, `app()->environment()`, config cached (`app()->configurationIsCached()`), routes cached (`app()->routesAreCached()`), maintenance mode (`app()->isDownForMaintenance()`), configured `session.driver`, `cache.default`, `queue.default`, and `StorageManager::isAvailable()`.
  - Performs **zero** database queries.
  - Database fields return `'Not checked'`.
- **Explicit check mode (`GET /iq-artisan/status?check_db=1`):**
  - Triggered only when the user clicks "Check application status".
  - Runs each check inside an independent `try/catch` with bounded connection handling:
    - Database connection (`DB::connection()->getPdo()` -> `Available` / `Unavailable`).
    - Sessions table (`Schema::hasTable(...)` using `session.table`, default `'sessions'`, only when `session.driver === 'database'`).
    - Cache table (`Schema::hasTable(...)` using `cache.stores.database.table`, default `'cache'`, only when `cache.default === 'database'`).
    - Jobs table (`Schema::hasTable(...)` using `queue.connections.database.table`, default `'jobs'`, only when `queue.default === 'database'`).
  - Never exposes DSNs, database passwords, hostnames, or `APP_KEY`.

---

## 20. Frontend State Management

Single-page Blade view (`resources/views/index.blade.php`) with three mutually exclusive states:
1. **Setup** (`partials/setup.blade.php`) — shown when `IQ_ARTISAN_PASSWORD` is missing/invalid.
2. **Authentication** (`partials/authentication.blade.php`) — centered password form.
3. **Console** (`partials/console.blade.php`) — command input with fixed `php artisan` prefix, quick commands, autocomplete, terminal output (`textContent` only), collapsible recovery diagnostics, confirmation dialog, and Lock button.

All JS lives in `partials/scripts.blade.php` wrapped in an IIFE `(function () { 'use strict'; ... })()`:
- `let accessToken = null;`
- `let requestEpoch = 0;` (incremented on lock/logout/401 so late responses from in-flight requests are ignored and never restore protected state).
- `pagehide` and `pageshow` (`event.persisted`) immediately clear `accessToken`, history, output, and metadata, restoring the password screen.
- Endpoint URLs are injected via `data-*` attributes generated by `route('iq-artisan.*')`.

---

## 21. Logging

`AuditLogger`:
- Writes JSON-lines to `storage/framework/iq-artisan/logs/iq-artisan-YYYY-MM-DD.log`.
- Logs: timestamp, event (`auth_success`, `auth_failure`, `rate_limited`, `policy_rejected`, `command_executed`, `command_failed`, `logout`), IP, canonical command name, exit code, duration_ms.
- Never logs passwords, raw tokens, `Authorization` headers, command output, or arguments.
- Rotates/prunes files older than `max_files` or exceeding `max_file_bytes`.
- Logging failures are handled safely and never bypass security checks or crash the response.

---

## 22. Concurrency

- `StorageManager::acquireExecutionLock()` uses `fopen(..., 'c+')` + `flock($fp, LOCK_EX | LOCK_NB)`.
- Stale lock metadata is tracked; OS-level `flock()` automatically releases if a PHP worker dies unexpectedly, avoiding unsafe time-based lock stealing while a process is still alive.
- Single-server local filesystem target for v1.0.0; multi-server shared-storage caveats are documented.

---

## 23. Recovery Scenarios & 24. Failure Scenarios

- **Supported recovery:** Missing `sessions`, `cache`, `users`, `jobs`, or app tables; pending migrations; broken host auth; unavailable default cache store; failed DB connection (for DB-independent commands and diagnostics).
- **Cannot recover:** Missing `vendor/`, broken Composer autoload, PHP syntax errors, exceptions in `AppServiceProvider::register()`/`boot()`, failing global middleware, missing `APP_KEY` if required by global middleware, unwritable filesystem, or web server/PHP outage.

---

## 25. Testing Strategy

Orchestra Testbench + PHPUnit covering:
- `ConfigurationTest`: defaults, publishing, custom prefix, missing/empty/weak password, disabled state, config cache, route cache, auto-discovery.
- `RecoveryTest`: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` with **no migrations run**; verifies setup/auth/commands/execution without DB tables, verifies `cache:clear` does not clear IQ Artisan tokens/rate-limits/locks, and runs a full end-to-end recovery test where a failing session-backed route is restored by running `migrate --force` through IQ Artisan.
- `AuthenticationTest` & `AccessTokenTest`: timing-safe verification, token hashing, TTL, idle timeout, logout revocation, password-change invalidation, storage failure fail-closed, no host auth/session/cookie.
- `RequestSecurityTest`: same-origin, cross-origin rejection, content-type, method restrictions, HTTPS in production, IP/CIDR allowlist, security headers, CSP nonce.
- `CommandExecutionTest` & `CommandSecurityTest` & `CommandPolicyTest`: allowlist, permanent blocklist priority, alias/abbreviation bypass prevention, option/argument validation, shell operator/multiline rejection, confirmation flow, concurrency lock, rate limiting, output truncation/sanitization.

---

## 26. Security Boundaries

- IQ Artisan is a highly privileged developer utility; the configured password is equivalent to administrative Artisan access.
- Allowlisting custom commands grants execution of that PHP command under the PHP worker's OS user.
- Arbitrary command output cannot be guaranteed 100% free of secrets if a command intentionally prints them.

---

## 27. Supported Laravel Versions

- Laravel 11 (`^11.0`, PHP `^8.2`)
- Laravel 12 (`^12.0`, PHP `^8.2`)
- Laravel 13 (`^13.0`, PHP `^8.3`)

---

## 28. Known Limitations

- Requires Laravel to successfully bootstrap (cannot recover from broken Composer autoload, syntax errors, or crashing global middleware/providers).
- Maintenance mode (`php artisan down`) blocks routes via Laravel's global `PreventRequestsDuringMaintenance` middleware unless the host app explicitly exempts the IQ Artisan prefix.
- Synchronous execution is subject to PHP `max_execution_time`, `memory_limit`, and web server timeouts.
- File-based locks and tokens target single-server deployments.

---

## 29. Publishing Strategy

- Valid `composer.json` with `tymiqly/iq-artisan`, MIT license, PSR-4 autoload, and Laravel auto-discovery.
- Clean `.gitignore`, `LICENSE`, `README.md`, `CHANGELOG.md`, `CONTRIBUTING.md`, `SECURITY.md`, `.github/workflows/tests.yml`.
- Prepared for manual `v1.0.0` Git tag and Packagist submission by the author.

