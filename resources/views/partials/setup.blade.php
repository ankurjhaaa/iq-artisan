<section class="iqa-card" aria-labelledby="iqa-setup-heading">
    <div class="iqa-brand">
        <div class="iqa-brand-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="4 17 10 11 4 5"></polyline>
                <line x1="12" y1="19" x2="20" y2="19"></line>
            </svg>
        </div>
        <h1 id="iqa-setup-heading" class="iqa-title">{{ $ui['title'] }}</h1>
        <p class="iqa-subtitle">Configuration Required</p>
    </div>

    <div class="iqa-alert iqa-alert-warning" role="status">
        IQ Artisan has not been configured yet or the configured password does not meet the minimum security length.
    </div>

    <p>Add the following variable to your Laravel <code>.env</code> file:</p>

    <pre class="iqa-code-block"><code>IQ_ARTISAN_PASSWORD="your-long-random-password"</code></pre>

    <p class="iqa-subtitle">
        Use a strong random password (minimum {{ config('iq-artisan.authentication.minimum_password_length', 16) }} characters).
        If your application uses cached configuration, clear or rebuild the configuration cache.
    </p>

    <div class="iqa-actions-row">
        <button type="button" id="iqa-copy-env-btn" class="iqa-btn iqa-btn-secondary iqa-btn-block">
            Copy configuration snippet
        </button>
        <button type="button" id="iqa-reload-btn" class="iqa-btn iqa-btn-primary iqa-btn-block">
            Reload page
        </button>
    </div>

    <p id="iqa-copy-env-feedback" class="iqa-note" role="status" aria-live="polite"></p>
</section>

