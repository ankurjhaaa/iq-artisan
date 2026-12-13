<section id="iqa-console-view" class="iqa-console" aria-labelledby="iqa-console-heading" hidden>
    <header class="iqa-panel iqa-header">
        <div class="iqa-header-brand">
            <div class="iqa-brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="4 17 10 11 4 5"></polyline>
                    <line x1="12" y1="19" x2="20" y2="19"></line>
                </svg>
            </div>
            <div>
                <h1 id="iqa-console-heading" class="iqa-title">{{ $ui['title'] }}</h1>
                <p class="iqa-subtitle">{{ $ui['description'] }}</p>
            </div>
        </div>

        <div class="iqa-header-meta">
            @if ($ui['show_environment'])
                <span id="iqa-meta-env" class="iqa-badge" hidden></span>
            @endif
            @if ($ui['show_laravel_version'])
                <span id="iqa-meta-laravel" class="iqa-badge" hidden></span>
            @endif
            @if ($ui['show_php_version'])
                <span id="iqa-meta-php" class="iqa-badge" hidden></span>
            @endif
            <button id="iqa-lock-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm">
                Lock
            </button>
        </div>
    </header>

    <div id="iqa-prod-warning" class="iqa-alert iqa-alert-warning" role="status" hidden>
        Production environment detected. Commands executed here directly affect the live application.
    </div>

    <div id="iqa-console-alert" class="iqa-alert iqa-alert-danger" role="alert" hidden></div>

    <div class="iqa-panel">
        <form id="iqa-command-form" method="post" action="{{ $routes['execute'] }}">
            <label for="iqa-command-input" class="iqa-label">Artisan Command</label>
            <div class="iqa-command-wrapper">
                <div class="iqa-command-bar">
                    <span class="iqa-prefix" aria-hidden="true">php artisan</span>
                    <input
                        id="iqa-command-input"
                        name="command"
                        type="text"
                        class="iqa-command-input"
                        placeholder="optimize:clear"
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="iqa-autocomplete-list"
                    >
                    <button id="iqa-run-btn" type="submit" class="iqa-btn iqa-btn-primary iqa-run-btn">
                        Run
                    </button>
                </div>

                <ul id="iqa-autocomplete-list" class="iqa-autocomplete" role="listbox" hidden></ul>
            </div>
        </form>

        @if ($ui['show_quick_commands'])
            <div id="iqa-quick-section" hidden>
                <p class="iqa-section-label">Quick Commands</p>
                <div id="iqa-quick-list" class="iqa-quick-list"></div>
            </div>
        @endif
    </div>

    <div class="iqa-panel">
        <div class="iqa-terminal-header">
            <div class="iqa-terminal-meta" role="status" aria-live="polite">
                <span id="iqa-output-status">Ready</span>
                <span id="iqa-output-exit" hidden></span>
                <span id="iqa-output-duration" hidden></span>
            </div>
            <div class="iqa-terminal-actions">
                <button id="iqa-copy-output-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm">
                    Copy output
                </button>
                <button id="iqa-clear-output-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm">
                    Clear
                </button>
            </div>
        </div>

        <pre id="iqa-terminal-output" class="iqa-terminal">Run an authorized Artisan command above to view output.</pre>
        <p id="iqa-truncated-note" class="iqa-note" hidden>Output was truncated because it exceeded the configured limit.</p>
    </div>

    @if ($ui['show_recovery_status'])
        <div class="iqa-panel">
            <div class="iqa-diag-header">
                <h2 class="iqa-diag-title">Application recovery status</h2>
                <div class="iqa-diag-actions">
                    <button id="iqa-diag-toggle-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm" aria-expanded="false" aria-controls="iqa-diag-body">
                        Show details
                    </button>
                    <button id="iqa-diag-check-btn" type="button" class="iqa-btn iqa-btn-primary iqa-btn-sm">
                        Check application status
                    </button>
                </div>
            </div>

            <div id="iqa-diag-body" hidden>
                <div id="iqa-diag-grid" class="iqa-diag-grid"></div>
            </div>
        </div>
    @endif
</section>

<dialog id="iqa-confirm-dialog" class="iqa-dialog" aria-labelledby="iqa-confirm-title">
    <h1 id="iqa-confirm-title" class="iqa-dialog-title">Confirm command execution</h1>
    <p class="iqa-dialog-desc">This command may modify application state:</p>
    <pre class="iqa-code-block"><code id="iqa-confirm-command"></code></pre>
    <form method="dialog">
        <div class="iqa-dialog-actions">
            <button type="submit" value="cancel" class="iqa-btn iqa-btn-secondary" autofocus>Cancel</button>
            <button type="submit" value="confirm" class="iqa-btn iqa-btn-primary">Execute</button>
        </div>
    </form>
</dialog>

