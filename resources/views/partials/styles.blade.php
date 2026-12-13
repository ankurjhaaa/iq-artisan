<style nonce="{{ $cspNonce }}">
    :root {
        --color-primary: #141d2e;
        --color-primary-hover: #1e293b;
        --color-background: #f8fafc;
        --color-surface: #ffffff;
        --color-border: #e2e8f0;
        --color-border-strong: #cbd5e1;
        --color-text: #0f172a;
        --color-muted: #64748b;
        --color-success: #16a34a;
        --color-danger: #dc2626;
        --color-warning: #d97706;
        --color-terminal: #0f172a;
        --color-terminal-text: #e2e8f0;
        --radius: 8px;
        --font-sans: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    }

    *,
    *::before,
    *::after {
        box-sizing: border-box;
    }

    html,
    body {
        margin: 0;
        padding: 0;
        background-color: var(--color-background);
        color: var(--color-text);
        font-family: var(--font-sans);
        font-size: 16px;
        line-height: 1.5;
        -webkit-font-smoothing: antialiased;
    }

    [hidden] {
        display: none !important;
    }

    .visually-hidden:where(:not(:focus-within, :active)) {
        position: absolute !important;
        clip-path: inset(50%) !important;
        overflow: hidden !important;
        width: 1px !important;
        height: 1px !important;
        margin: -1px !important;
        padding: 0 !important;
        border: 0 !important;
        white-space: nowrap !important;
    }

    :where(button, input, summary, [tabindex]):focus-visible {
        outline: 2px solid var(--color-primary);
        outline-offset: 2px;
    }

    .iqa-shell {
        min-height: 100dvh;
        padding: 1.5rem 1rem;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .iqa-card {
        width: 100%;
        max-width: 440px;
        margin: auto 0;
        background-color: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: var(--radius);
        padding: 2rem;
    }

    .iqa-brand {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-bottom: 1.5rem;
    }

    .iqa-brand-icon {
        width: 44px;
        height: 44px;
        border-radius: var(--radius);
        background-color: var(--color-primary);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.75rem;
    }

    .iqa-title {
        margin: 0;
        font-size: 1.375rem;
        font-weight: 700;
        color: var(--color-text);
    }

    .iqa-subtitle {
        margin: 0.25rem 0 0;
        font-size: 0.875rem;
        color: var(--color-muted);
    }

    .iqa-form-group {
        margin-bottom: 1rem;
    }

    .iqa-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 600;
        margin-bottom: 0.375rem;
        color: var(--color-text);
    }

    .iqa-password-wrap {
        position: relative;
        display: flex;
        align-items: stretch;
    }

    .iqa-input {
        width: 100%;
        font: inherit;
        font-size: max(1rem, 1em);
        padding: 0.625rem 0.75rem;
        min-height: 44px;
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        background-color: var(--color-surface);
        color: var(--color-text);
    }

    .iqa-password-wrap .iqa-input {
        padding-right: 4.5rem;
    }

    .iqa-toggle-pw {
        position: absolute;
        right: 0.375rem;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: 1px solid var(--color-border);
        border-radius: 6px;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--color-muted);
        cursor: pointer;
        min-height: 30px;
    }

    .iqa-toggle-pw:hover {
        color: var(--color-text);
        border-color: var(--color-border-strong);
    }

    .iqa-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        font: inherit;
        font-size: 0.9375rem;
        font-weight: 600;
        min-height: 44px;
        padding: 0.625rem 1.125rem;
        border-radius: var(--radius);
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
    }

    .iqa-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .iqa-btn-primary {
        background-color: var(--color-primary);
        color: #ffffff;
    }

    .iqa-btn-primary:hover:not(:disabled) {
        background-color: var(--color-primary-hover);
    }

    .iqa-btn-secondary {
        background-color: var(--color-surface);
        color: var(--color-text);
        border-color: var(--color-border-strong);
    }

    .iqa-btn-secondary:hover:not(:disabled) {
        background-color: var(--color-background);
    }

    .iqa-btn-block {
        width: 100%;
    }

    .iqa-btn-sm {
        min-height: 34px;
        padding: 0.375rem 0.75rem;
        font-size: 0.8125rem;
    }

    .iqa-alert {
        border-radius: var(--radius);
        padding: 0.75rem 0.875rem;
        font-size: 0.875rem;
        margin-bottom: 1rem;
        border: 1px solid var(--color-border);
    }

    .iqa-alert-danger {
        background-color: #fef2f2;
        border-color: #fecaca;
        color: var(--color-danger);
    }

    .iqa-alert-warning {
        background-color: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }

    .iqa-alert-success {
        background-color: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }

    .iqa-note {
        margin: 1rem 0 0;
        font-size: 0.8125rem;
        color: var(--color-muted);
        text-align: center;
    }

    .iqa-code-block {
        font-family: var(--font-mono);
        font-size: 0.8125rem;
        background-color: var(--color-terminal);
        color: var(--color-terminal-text);
        padding: 0.875rem 1rem;
        border-radius: var(--radius);
        overflow-x: auto;
        margin: 0.75rem 0;
    }

    .iqa-actions-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    /* Console Layout */
    .iqa-console {
        width: 100%;
        max-width: 960px;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .iqa-panel {
        background-color: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: var(--radius);
        padding: 1.25rem;
    }

    .iqa-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .iqa-header-brand {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .iqa-header-brand .iqa-brand-icon {
        margin-bottom: 0;
        width: 38px;
        height: 38px;
    }

    .iqa-header-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .iqa-badge {
        display: inline-flex;
        align-items: center;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.625rem;
        border-radius: 6px;
        background-color: var(--color-background);
        border: 1px solid var(--color-border);
        color: var(--color-text);
    }

    .iqa-badge-prod {
        background-color: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }

    /* Command Input */
    .iqa-command-wrapper {
        position: relative;
    }

    .iqa-command-bar {
        display: flex;
        align-items: stretch;
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        background-color: var(--color-surface);
        overflow: hidden;
    }

    .iqa-command-bar:focus-within {
        outline: 2px solid var(--color-primary);
        outline-offset: 2px;
    }

    .iqa-prefix {
        display: flex;
        align-items: center;
        padding: 0 0.875rem;
        background-color: var(--color-background);
        border-right: 1px solid var(--color-border);
        font-family: var(--font-mono);
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--color-primary);
        user-select: none;
        white-space: nowrap;
    }

    .iqa-command-input {
        flex: 1;
        min-width: 0;
        border: 0;
        padding: 0.625rem 0.875rem;
        min-height: 46px;
        font-family: var(--font-mono);
        font-size: max(1rem, 0.9375rem);
        color: var(--color-text);
        background-color: transparent;
        outline: none;
    }

    .iqa-run-btn {
        border: 0;
        border-left: 1px solid var(--color-primary);
        border-radius: 0;
        min-width: 84px;
    }

    .iqa-autocomplete {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 4px);
        z-index: 20;
        background-color: var(--color-surface);
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        list-style: none;
        margin: 0;
        padding: 0.25rem;
        max-height: 220px;
        overflow-y: auto;
    }

    .iqa-autocomplete-item {
        padding: 0.5rem 0.75rem;
        font-family: var(--font-mono);
        font-size: 0.875rem;
        border-radius: 6px;
        cursor: pointer;
    }

    .iqa-autocomplete-item[aria-selected="true"],
    .iqa-autocomplete-item:hover {
        background-color: var(--color-primary);
        color: #ffffff;
    }

    /* Quick Commands */
    .iqa-section-label {
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--color-muted);
        margin: 1rem 0 0.5rem;
    }

    .iqa-quick-list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .iqa-quick-btn {
        font-family: var(--font-mono);
        font-size: 0.8125rem;
        padding: 0.375rem 0.625rem;
        min-height: 32px;
        background-color: var(--color-background);
        border: 1px solid var(--color-border);
        border-radius: 6px;
        color: var(--color-text);
        cursor: pointer;
    }

    .iqa-quick-btn:hover:not(:disabled) {
        border-color: var(--color-primary);
        background-color: #f1f5f9;
    }

    /* Terminal Output */
    .iqa-terminal-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
    }

    .iqa-terminal-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.8125rem;
        color: var(--color-muted);
    }

    .iqa-status-ok {
        color: var(--color-success);
        font-weight: 600;
    }

    .iqa-status-fail {
        color: var(--color-danger);
        font-weight: 600;
    }

    .iqa-terminal-actions {
        display: flex;
        gap: 0.5rem;
    }

    .iqa-terminal {
        background-color: var(--color-terminal);
        color: var(--color-terminal-text);
        font-family: var(--font-mono);
        font-size: 0.84375rem;
        line-height: 1.55;
        padding: 1rem;
        border-radius: var(--radius);
        min-height: 220px;
        max-height: 460px;
        overflow: auto;
        white-space: pre;
        margin: 0;
    }

    /* Diagnostics */
    .iqa-diag-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .iqa-diag-title {
        margin: 0;
        font-size: 0.9375rem;
        font-weight: 600;
    }

    .iqa-diag-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .iqa-diag-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 0.75rem;
        margin-top: 1rem;
    }

    .iqa-diag-item {
        padding: 0.625rem 0.75rem;
        border: 1px solid var(--color-border);
        border-radius: 6px;
        background-color: var(--color-background);
    }

    .iqa-diag-key {
        display: block;
        font-size: 0.75rem;
        color: var(--color-muted);
    }

    .iqa-diag-val {
        display: block;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--color-text);
        margin-top: 0.125rem;
    }

    /* Native Modal Dialog */
    dialog.iqa-dialog {
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        padding: 1.5rem;
        max-width: 440px;
        width: calc(100% - 2rem);
        background-color: var(--color-surface);
        color: var(--color-text);
    }

    dialog.iqa-dialog:modal {
        overscroll-behavior: contain;
    }

    dialog.iqa-dialog::backdrop {
        background-color: rgba(15, 23, 42, 0.55);
        overflow: hidden;
        overscroll-behavior: contain;
    }

    .iqa-dialog-title {
        margin: 0 0 0.5rem;
        font-size: 1.125rem;
        font-weight: 700;
    }

    .iqa-dialog-desc {
        margin: 0 0 0.75rem;
        font-size: 0.875rem;
        color: var(--color-muted);
    }

    .iqa-dialog-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        margin-top: 1.25rem;
    }

    @media (max-width: 640px) {
        .iqa-card {
            padding: 1.5rem 1.25rem;
        }

        .iqa-panel {
            padding: 1rem;
        }

        .iqa-prefix {
            padding: 0 0.625rem;
            font-size: 0.8125rem;
        }
    }
</style>

