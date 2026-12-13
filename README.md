# IQ Artisan

**Laravel Artisan & Recovery Console**

Recover your Laravel application directly from your browser. IQ Artisan provides a lightweight, password-protected, database-independent Artisan console designed to remain accessible even when normal application routes fail due to missing database tables, pending migrations, broken sessions, or unavailable cache storage.

---

## Main Features

- Browser-based Artisan execution without SSH.
- Database-independent recovery console.
- Works without a `sessions` table.
- Works without a `cache` table.
- No `users` table or host authentication dependency.
- No package database migrations.
- Independent temporary page-scoped bearer token authentication.
- Independent file-based storage (`storage/framework/iq-artisan`) isolated from `cache:clear` and `optimize:clear`.
- No frontend build tools (pure Blade, Vanilla CSS, Vanilla JS).
- Configurable quick commands and command autocomplete.
- Permanent destructive command restrictions + configurable additional blocklist.
- Explicit command allowlist with argument and option validation.
- Explicit confirmation flow for state-changing commands.
- Opt-in recovery diagnostics.

---

## Requirements

- PHP `^8.2` (PHP 8.2+ for Laravel 11 & 12; PHP 8.3+ for Laravel 13)
- Laravel `11.x`, `12.x`, or `13.x`

---

## Quick Start

Install via Composer:

```bash
composer require tymiqly/iq-artisan
```

Add a strong random password to your `.env` file:

```env
IQ_ARTISAN_PASSWORD="your-long-random-password"
```

Open in your browser:

```text
https://your-domain.com/iq-artisan
```

No migrations, no user accounts, no Redis, and no `npm run build` are required.

---

## Recovery Example

Consider a newly deployed Laravel application configured with:

```env
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Before migrations run, the normal website fails with:

```text
SQLSTATE[42S02]: Base table or view not found: Table 'sessions' doesn't exist
```

With IQ Artisan installed:

1. Open `/iq-artisan`.
2. Enter your `IQ_ARTISAN_PASSWORD`.
3. Run `migrate --force` (and confirm the prompt).
4. Missing tables (`sessions`, `cache`, `jobs`, etc.) are created and your normal website becomes accessible.

> **Note:** IQ Artisan requires Laravel to bootstrap successfully. It cannot recover from missing `vendor/` files, PHP syntax errors, or exceptions thrown inside global middleware or application service providers.

---

## Configuration

### Publishing Configuration (Optional)

```bash
php artisan iq-artisan:install
# or
php artisan vendor:publish --tag=iq-artisan-config
```

### Configuration Caching

If your application uses `php artisan config:cache`, clear or rebuild the configuration cache whenever you change `IQ_ARTISAN_PASSWORD` or `IQ_ARTISAN_ENABLED`:

```bash
php artisan config:clear
```

### Custom Route Prefix

```env
IQ_ARTISAN_PATH=recovery-console
```

### Disabling IQ Artisan

Recommended on production when not actively needed:

```env
IQ_ARTISAN_ENABLED=false
```

When disabled, all IQ Artisan endpoints return HTTP `404`.

---

## Authentication & Security Model

- **Temporary Page-Based Authentication:** Tokens are held only in JavaScript memory (`let accessToken = null`). Refreshing, closing the tab, duplicating the tab, or navigating away requires re-entering the password.
- **Server-Side Expiration:** Tokens expire after `token_ttl_minutes` (default `60`) or `idle_timeout_minutes` (default `15`).
- **Password Rotation:** Changing `IQ_ARTISAN_PASSWORD` immediately invalidates all previously issued tokens.
- **Same-Origin Enforcement:** State-changing requests require `application/json` and matching `Origin`/`Referer` headers. No permissive CORS headers are emitted.
- **HTTPS:** Required in production by default (`security.require_https_in_production`).
- **IP Restrictions:** Optionally restrict access via `security.allowed_ips` (supports exact IPs and CIDR ranges).
- **Independent Rate Limiting:** Default `5` failed login attempts per `60` seconds and `15` command executions per minute, stored independently of Laravel's default cache.

---

## Command Security

### Permanent Blocked Commands

IQ Artisan permanently blocks interactive shells, infinite daemon workers, secret-exposing commands, and `down` regardless of configuration:

`db`, `tinker`, `serve`, `down`, `key:generate`, `env:encrypt`, `env:decrypt`, `config:show`, `queue:work`, `queue:listen`, `schedule:work`, `horizon`, `reverb:start`, `octane:start`, `pail`.

Destructive migration and seeding commands (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, `db:seed`) are **disabled by default** (not in `allowed_commands`), but can be explicitly enabled in `config/iq-artisan.php` if you need them during initial setup.

### Allowed Commands & Custom Policies

Only commands listed in `allowed_commands` can be listed or executed. Custom commands added to `allowed_commands` accept zero user-supplied arguments or options unless explicitly permitted in `command_policies`:

```php
'allowed_commands' => [
    'optimize:clear',
    'migrate',
    'app:sync-products',
],

'command_policies' => [
    'app:sync-products' => [
        'allow_arguments' => false,
        'allowed_options' => ['dry-run'],
    ],
],
```

---

## Maintenance Mode

If your application is in maintenance mode (`php artisan down`), Laravel's global `PreventRequestsDuringMaintenance` middleware runs before package routes. To allow `/iq-artisan` during maintenance mode in Laravel 11–13, exempt the prefix in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->preventRequestsDuringMaintenance(except: [
        'iq-artisan',
        'iq-artisan/*',
    ]);
})
```

---

## Known Limitations

- IQ Artisan is **not** a replacement for SSH or an interactive terminal.
- Requires Laravel to bootstrap without fatal errors in `AppServiceProvider` or global middleware.
- Synchronous execution is bounded by PHP `max_execution_time`, `memory_limit`, and web server timeouts.
- File-based locks and tokens target single-server deployments (multi-server deployments without shared sticky storage should use SSH/CI).
- Custom allowlisted commands run with the PHP worker's permissions and cannot be sandboxed.

---

## Testing

```bash
composer test
# or
vendor/bin/phpunit
```

---

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## Security

See [SECURITY.md](SECURITY.md) for threat model details and vulnerability reporting.

## License

MIT — see [LICENSE](LICENSE).

