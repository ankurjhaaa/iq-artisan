<style nonce="{{ $cspNonce }}">
    :root,
    :root[data-theme="dark"] {
        color-scheme: dark;
        --color-primary: #2d5a88;
        --color-primary-hover: #376ca3;
        --color-primary-border: #3c70a4;
        --color-background: #0f1115;
        --color-surface: #171a20;
        --color-surface-alt: #1d2129;
        --color-border: #2a2f3a;
        --color-border-strong: #3a4150;
        --color-text: #d5d9e2;
        --color-heading: #edf0f5;
        --color-muted: #848d9c;
        --color-link: #60a5fa;
        --color-success: #4ade80;
        --color-danger: #f87171;
        --color-warning: #fbbf24;
        --color-terminal: #090b0e;
        --color-terminal-text: #c9d1d9;
        --color-alert-danger-bg: #2a1417;
        --color-alert-danger-border: #5c2329;
        --color-alert-danger-text: #fca5a5;
        --color-alert-warning-bg: #272010;
        --color-alert-warning-border: #5a4618;
        --color-alert-warning-text: #fcd34d;
        --radius: 3px;
        --font-sans: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    }

    :root[data-theme="light"] {
        color-scheme: light;
        --color-primary: #141d2e;
        --color-primary-hover: #1e293b;
        --color-primary-border: #141d2e;
        --color-background: #f1f5f9;
        --color-surface: #ffffff;
        --color-surface-alt: #f8fafc;
        --color-border: #cbd5e1;
        --color-border-strong: #94a3b8;
        --color-text: #1e293b;
        --color-heading: #0f172a;
        --color-muted: #475569;
        --color-link: #1d4ed8;
        --color-success: #15803d;
        --color-danger: #b91c1c;
        --color-warning: #b45309;
        --color-terminal: #0f172a;
        --color-terminal-text: #e2e8f0;
        --color-alert-danger-bg: #fef2f2;
        --color-alert-danger-border: #fecaca;
        --color-alert-danger-text: #b91c1c;
        --color-alert-warning-bg: #fffbeb;
        --color-alert-warning-border: #fde68a;
        --color-alert-warning-text: #92400e;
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
        font-size: 14px;
        line-height: 1.45;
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

    :where(a, button, input, summary, [tabindex]):focus-visible {
        outline: 1px solid var(--color-link);
        outline-offset: 1px;
    }

    .iqa-page {
        min-height: 100dvh;
        display: flex;
        flex-direction: column;
    }

    /* Sticky Top Navbar */
    .iqa-navbar {
        position: sticky;
        top: 0;
        z-index: 30;
        background-color: var(--color-surface);
        border-bottom: 1px solid var(--color-border-strong);
    }

    .iqa-navbar-inner {
        max-width: 1160px;
        margin: 0 auto;
        padding: 0.45rem 0.875rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .iqa-navbar-brand {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .iqa-navbar-title {
        font-family: var(--font-mono);
        font-size: 0.9375rem;
        font-weight: 700;
        color: var(--color-heading);
    }

    .iqa-navbar-sub {
        font-size: 0.75rem;
        color: var(--color-muted);
        border-left: 1px solid var(--color-border);
        padding-left: 0.5rem;
    }

    .iqa-navbar-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.375rem;
    }

    .iqa-main {
        flex: 1;
        width: 100%;
        max-width: 1160px;
        margin: 0 auto;
        padding: 0.875rem;
        display: flex;
        flex-direction: column;
    }

    /* Footer */
    .iqa-footer {
        background-color: var(--color-surface);
        border-top: 1px solid var(--color-border);
    }

    .iqa-footer-inner {
        max-width: 1160px;
        margin: 0 auto;
        padding: 0.5rem 0.875rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        font-size: 0.75rem;
        color: var(--color-muted);
    }

    .iqa-footer-link {
        color: var(--color-link);
        font-weight: 600;
        text-decoration: none;
    }

    .iqa-footer-link:hover {
        text-decoration: underline;
    }

    /* Auth / Setup Card */
    .iqa-card {
        width: 100%;
        max-width: 390px;
        margin: auto;
        background-color: var(--color-surface);
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        padding: 1.25rem;
    }

    .iqa-brand {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid var(--color-border);
    }

    .iqa-brand-icon {
        width: 32px;
        height: 32px;
        border-radius: var(--radius);
        background-color: var(--color-terminal);
        border: 1px solid var(--color-border-strong);
        color: #4ade80;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.5rem;
    }

    .iqa-brand-icon-sm {
        width: 24px;
        height: 24px;
        margin-bottom: 0;
    }

    .iqa-title {
        margin: 0;
        font-size: 1.0625rem;
        font-weight: 700;
        color: var(--color-heading);
        font-family: var(--font-mono);
    }

    .iqa-subtitle {
        margin: 0.15rem 0 0;
        font-size: 0.75rem;
        color: var(--color-muted);
    }

    .iqa-form-group {
        margin-bottom: 0.75rem;
    }

    .iqa-label {
        display: block;
        font-size: 0.6875rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
        color: var(--color-muted);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .iqa-password-wrap {
        position: relative;
        display: flex;
        align-items: stretch;
    }

    .iqa-input {
        width: 100%;
        font: inherit;
        font-family: var(--font-mono);
        font-size: 0.875rem;
        padding: 0.45rem 0.625rem;
        min-height: 36px;
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        background-color: var(--color-surface-alt);
        color: var(--color-heading);
    }

    .iqa-password-wrap .iqa-input {
        padding-right: 3.75rem;
    }

    .iqa-toggle-pw {
        position: absolute;
        right: 0.25rem;
        top: 50%;
        transform: translateY(-50%);
        background: var(--color-surface);
        border: 1px solid var(--color-border-strong);
        border-radius: 2px;
        padding: 0.15rem 0.45rem;
        font-size: 0.6875rem;
        font-weight: 600;
        color: var(--color-muted);
        cursor: pointer;
        min-height: 24px;
    }

    .iqa-toggle-pw:hover {
        color: var(--color-heading);
    }

    .iqa-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        font: inherit;
        font-size: 0.8125rem;
        font-weight: 600;
        min-height: 34px;
        padding: 0.35rem 0.75rem;
        border-radius: var(--radius);
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
    }

    .iqa-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .iqa-btn-primary {
        background-color: var(--color-primary);
        border-color: var(--color-primary-border);
        color: #f8fafc;
    }

    .iqa-btn-primary:hover:not(:disabled) {
        background-color: var(--color-primary-hover);
    }

    .iqa-btn-secondary {
        background-color: var(--color-surface-alt);
        color: var(--color-text);
        border-color: var(--color-border-strong);
    }

    .iqa-btn-secondary:hover:not(:disabled) {
        border-color: var(--color-link);
    }

    .iqa-btn-block {
        width: 100%;
    }

    .iqa-btn-sm {
        min-height: 26px;
        padding: 0.15rem 0.5rem;
        font-size: 0.75rem;
    }

    .iqa-alert {
        border-radius: var(--radius);
        padding: 0.5rem 0.625rem;
        font-size: 0.75rem;
        margin-bottom: 0.625rem;
        border: 1px solid var(--color-border-strong);
    }

    .iqa-alert-danger {
        background-color: var(--color-alert-danger-bg);
        border-color: var(--color-alert-danger-border);
        color: var(--color-alert-danger-text);
    }

    .iqa-alert-warning {
        background-color: var(--color-alert-warning-bg);
        border-color: var(--color-alert-warning-border);
        color: var(--color-alert-warning-text);
    }

    .iqa-note {
        margin: 0.75rem 0 0;
        font-size: 0.75rem;
        color: var(--color-muted);
        text-align: center;
    }

    .iqa-code-block {
        font-family: var(--font-mono);
        font-size: 0.75rem;
        background-color: var(--color-terminal);
        color: #4ade80;
        border: 1px solid var(--color-border);
        padding: 0.55rem 0.75rem;
        border-radius: var(--radius);
        overflow-x: auto;
        margin: 0.5rem 0;
    }

    .iqa-actions-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.375rem;
        margin-top: 0.75rem;
    }

    .iqa-badge {
        display: inline-flex;
        align-items: center;
        font-family: var(--font-mono);
        font-size: 0.6875rem;
        font-weight: 600;
        padding: 0.15rem 0.45rem;
        border-radius: 2px;
        background-color: var(--color-surface-alt);
        border: 1px solid var(--color-border-strong);
        color: var(--color-muted);
    }

    .iqa-badge-prod {
        background-color: var(--color-alert-warning-bg);
        border-color: var(--color-alert-warning-border);
        color: var(--color-alert-warning-text);
    }

    /* Two-Column Console Workspace */
    .iqa-console {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 0.625rem;
    }

    .iqa-console-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 310px;
        gap: 0.625rem;
        align-items: start;
    }

    .iqa-col-main,
    .iqa-col-side {
        display: flex;
        flex-direction: column;
        gap: 0.625rem;
        min-width: 0;
    }

    .iqa-panel {
        background-color: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: var(--radius);
        padding: 0.75rem;
    }

    .iqa-side-title {
        margin: 0 0 0.5rem;
        font-family: var(--font-mono);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--color-muted);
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
        background-color: var(--color-terminal);
        overflow: hidden;
    }

    .iqa-command-bar:focus-within {
        border-color: var(--color-link);
    }

    .iqa-prefix {
        display: flex;
        align-items: center;
        padding: 0 0.625rem;
        background-color: #161b22;
        border-right: 1px solid #2a2f3a;
        font-family: var(--font-mono);
        font-size: 0.8125rem;
        font-weight: 600;
        color: #4ade80;
        user-select: none;
        white-space: nowrap;
    }

    .iqa-command-input {
        flex: 1;
        min-width: 0;
        border: 0;
        padding: 0.4rem 0.625rem;
        min-height: 36px;
        font-family: var(--font-mono);
        font-size: 0.875rem;
        color: #f8fafc;
        background-color: transparent;
        outline: none;
    }

    .iqa-run-btn {
        border: 0;
        border-left: 1px solid var(--color-primary-border);
        border-radius: 0;
        min-width: 68px;
    }

    .iqa-autocomplete {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 2px);
        z-index: 20;
        background-color: var(--color-surface);
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        list-style: none;
        margin: 0;
        padding: 0.2rem;
        max-height: 180px;
        overflow-y: auto;
    }

    .iqa-autocomplete-item {
        padding: 0.3rem 0.55rem;
        font-family: var(--font-mono);
        font-size: 0.75rem;
        border-radius: 2px;
        cursor: pointer;
    }

    .iqa-autocomplete-item[aria-selected="true"],
    .iqa-autocomplete-item:hover {
        background-color: var(--color-primary);
        color: #ffffff;
    }

    /* Quick Commands */
    .iqa-quick-list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
    }

    .iqa-quick-btn {
        font-family: var(--font-mono);
        font-size: 0.75rem;
        padding: 0.2rem 0.45rem;
        min-height: 26px;
        background-color: var(--color-surface-alt);
        border: 1px solid var(--color-border-strong);
        border-radius: 2px;
        color: var(--color-text);
        cursor: pointer;
    }

    .iqa-quick-btn:hover:not(:disabled) {
        border-color: var(--color-link);
    }

    /* Terminal Output */
    .iqa-terminal-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.375rem;
        margin-bottom: 0.5rem;
    }

    .iqa-terminal-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.625rem;
        font-family: var(--font-mono);
        font-size: 0.75rem;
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
        gap: 0.35rem;
    }

    .iqa-terminal {
        background-color: var(--color-terminal);
        color: var(--color-terminal-text);
        border: 1px solid var(--color-border);
        font-family: var(--font-mono);
        font-size: 0.8125rem;
        line-height: 1.45;
        padding: 0.75rem;
        border-radius: var(--radius);
        min-height: 300px;
        max-height: 520px;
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
        gap: 0.375rem;
    }

    .iqa-diag-header .iqa-side-title {
        margin-bottom: 0;
    }

    .iqa-diag-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.3rem;
    }

    .iqa-diag-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.35rem;
        margin-top: 0.625rem;
    }

    .iqa-diag-item {
        padding: 0.35rem 0.45rem;
        border: 1px solid var(--color-border);
        border-radius: 2px;
        background-color: var(--color-surface-alt);
    }

    .iqa-diag-key {
        display: block;
        font-size: 0.6875rem;
        color: var(--color-muted);
    }

    .iqa-diag-val {
        display: block;
        font-family: var(--font-mono);
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--color-heading);
        margin-top: 0.05rem;
    }

    /* Native Modal Dialog */
    dialog.iqa-dialog {
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius);
        padding: 1rem;
        max-width: 400px;
        width: calc(100% - 2rem);
        background-color: var(--color-surface);
        color: var(--color-text);
    }

    dialog.iqa-dialog:modal {
        overscroll-behavior: contain;
    }

    dialog.iqa-dialog::backdrop {
        background-color: rgba(0, 0, 0, 0.72);
        overflow: hidden;
        overscroll-behavior: contain;
    }

    .iqa-dialog-title {
        margin: 0 0 0.35rem;
        font-size: 0.9375rem;
        font-weight: 700;
        font-family: var(--font-mono);
        color: var(--color-heading);
    }

    .iqa-dialog-desc {
        margin: 0 0 0.5rem;
        font-size: 0.8125rem;
        color: var(--color-muted);
    }

    .iqa-dialog-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.375rem;
        margin-top: 0.875rem;
    }

    @media (max-width: 860px) {
        .iqa-console-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .iqa-navbar-sub {
            display: none;
        }

        .iqa-card {
            padding: 1rem;
        }

        .iqa-panel {
            padding: 0.625rem;
        }

        .iqa-prefix {
            padding: 0 0.5rem;
            font-size: 0.75rem;
        }
    }
</style>
