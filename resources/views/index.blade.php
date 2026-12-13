<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $ui['title'] }} — {{ $ui['description'] }}</title>
    @include('iq-artisan::partials.styles')
</head>
<body>
    <div id="iq-artisan-app"
         class="iqa-page"
         data-configured="{{ $isConfigured ? '1' : '0' }}"
         data-auth-url="{{ $routes['authenticate'] }}"
         data-logout-url="{{ $routes['logout'] }}"
         data-commands-url="{{ $routes['commands'] }}"
         data-execute-url="{{ $routes['execute'] }}"
         data-status-url="{{ $routes['status'] }}"
         data-history-limit="{{ $ui['history_limit'] }}"
         data-show-quick-commands="{{ $ui['show_quick_commands'] ? '1' : '0' }}"
         data-show-environment="{{ $ui['show_environment'] ? '1' : '0' }}"
         data-show-laravel-version="{{ $ui['show_laravel_version'] ? '1' : '0' }}"
         data-show-php-version="{{ $ui['show_php_version'] ? '1' : '0' }}"
         data-show-recovery-status="{{ $ui['show_recovery_status'] ? '1' : '0' }}">

        <header class="iqa-navbar">
            <div class="iqa-navbar-inner">
                <div class="iqa-navbar-brand">
                    <span class="iqa-brand-icon iqa-brand-icon-sm" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="4 17 10 11 4 5"></polyline>
                            <line x1="12" y1="19" x2="20" y2="19"></line>
                        </svg>
                    </span>
                    <span class="iqa-navbar-title">{{ $ui['title'] }}</span>
                    <span class="iqa-navbar-sub">{{ $ui['description'] }}</span>
                </div>

                <div class="iqa-navbar-actions">
                    @if ($isConfigured)
                        @if ($ui['show_environment'])
                            <span id="iqa-meta-env" class="iqa-badge" hidden></span>
                        @endif
                        @if ($ui['show_laravel_version'])
                            <span id="iqa-meta-laravel" class="iqa-badge" hidden></span>
                        @endif
                        @if ($ui['show_php_version'])
                            <span id="iqa-meta-php" class="iqa-badge" hidden></span>
                        @endif
                    @endif

                    <button id="iqa-theme-toggle"
                            type="button"
                            class="iqa-btn iqa-btn-secondary iqa-btn-sm"
                            aria-pressed="true"
                            aria-label="Switch to light mode">
                        Light
                    </button>

                    @if ($isConfigured)
                        <button id="iqa-lock-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm" hidden>
                            Lock
                        </button>
                    @endif
                </div>
            </div>
        </header>

        <main class="iqa-main">
            @if (! $isConfigured)
                @include('iq-artisan::partials.setup')
            @else
                @include('iq-artisan::partials.authentication')
                @include('iq-artisan::partials.console')
            @endif
        </main>

        <footer class="iqa-footer">
            <div class="iqa-footer-inner">
                <span>{{ $ui['title'] }} &mdash; {{ $ui['description'] }}</span>
                <span>Built by <a href="https://tymiqly.com" target="_blank" rel="noopener noreferrer" class="iqa-footer-link">Tymiqly</a></span>
            </div>
        </footer>
    </div>

    <script nonce="{{ $cspNonce }}">
        (function () {
            'use strict';
            const root = document.documentElement;
            const themeBtn = document.getElementById('iqa-theme-toggle');
            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    const isDark = root.getAttribute('data-theme') !== 'light';
                    const next = isDark ? 'light' : 'dark';
                    root.setAttribute('data-theme', next);
                    themeBtn.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
                    themeBtn.setAttribute('aria-label', next === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
                    themeBtn.textContent = next === 'dark' ? 'Light' : 'Dark';
                });
            }
        })();
    </script>

    @if ($isConfigured)
        @include('iq-artisan::partials.scripts')
    @else
        <script nonce="{{ $cspNonce }}">
            (function () {
                'use strict';
                const copyBtn = document.getElementById('iqa-copy-env-btn');
                const reloadBtn = document.getElementById('iqa-reload-btn');
                const feedback = document.getElementById('iqa-copy-env-feedback');

                if (copyBtn) {
                    copyBtn.addEventListener('click', async () => {
                        const snippet = 'IQ_ARTISAN_PASSWORD="your-long-random-password"';
                        try {
                            await navigator.clipboard.writeText(snippet);
                            if (feedback) {
                                feedback.textContent = 'Copied to clipboard.';
                            }
                        } catch (_) {
                            if (feedback) {
                                feedback.textContent = 'Copy manually from the snippet above.';
                            }
                        }
                    });
                }

                if (reloadBtn) {
                    reloadBtn.addEventListener('click', () => {
                        window.location.reload();
                    });
                }
            })();
        </script>
    @endif
</body>
</html>
