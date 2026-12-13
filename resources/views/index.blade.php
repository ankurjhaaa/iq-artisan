<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $ui['title'] }} — {{ $ui['description'] }}</title>
    @include('iq-artisan::partials.styles')
</head>
<body>
    <main id="iq-artisan-app"
          class="iqa-shell"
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
        @if (! $isConfigured)
            @include('iq-artisan::partials.setup')
        @else
            @include('iq-artisan::partials.authentication')
            @include('iq-artisan::partials.console')
        @endif
    </main>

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

