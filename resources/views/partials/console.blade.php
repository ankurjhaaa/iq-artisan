<section id="iqa-console-view" class="iqa-console" aria-labelledby="iqa-console-heading" hidden>
    <h1 id="iqa-console-heading" class="visually-hidden">{{ $ui['title'] }} Console</h1>

    <div id="iqa-prod-warning" class="iqa-alert iqa-alert-warning" role="status" hidden>
        Production environment detected. Commands executed here directly affect the live application.
    </div>

    <div id="iqa-console-alert" class="iqa-alert iqa-alert-danger" role="alert" hidden></div>

    <div class="iqa-console-grid">
        <div class="iqa-col-main">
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
                            Copy
                        </button>
                        <button id="iqa-clear-output-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm">
                            Clear
                        </button>
                    </div>
                </div>

                <pre id="iqa-terminal-output" class="iqa-terminal">Run an authorized Artisan command above to view output.</pre>
                <p id="iqa-truncated-note" class="iqa-note" hidden>Output was truncated because it exceeded the configured limit.</p>
            </div>
        </div>

        <aside class="iqa-col-side" aria-label="Recovery Tools">
            @if ($ui['show_quick_commands'])
                <div id="iqa-quick-section" class="iqa-panel" hidden>
                    <h2 class="iqa-side-title">Quick Commands</h2>
                    <div id="iqa-quick-list" class="iqa-quick-list"></div>
                </div>
            @endif

            @if ($ui['show_recovery_status'])
                <div class="iqa-panel">
                    <div class="iqa-diag-header">
                        <h2 class="iqa-side-title">Recovery Status</h2>
                        <div class="iqa-diag-actions">
                            <button id="iqa-diag-toggle-btn" type="button" class="iqa-btn iqa-btn-secondary iqa-btn-sm" aria-expanded="false" aria-controls="iqa-diag-body">
                                Details
                            </button>
                            <button id="iqa-diag-check-btn" type="button" class="iqa-btn iqa-btn-primary iqa-btn-sm">
                                Check DB
                            </button>
                        </div>
                    </div>

                    <div id="iqa-diag-body" hidden>
                        <div id="iqa-diag-grid" class="iqa-diag-grid"></div>
                    </div>
                </div>
            @endif
        </aside>
    </div>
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
