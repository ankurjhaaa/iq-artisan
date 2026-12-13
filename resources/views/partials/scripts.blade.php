<script nonce="{{ $cspNonce }}">
(function () {
    'use strict';

    const app = document.getElementById('iq-artisan-app');
    if (!app || app.dataset.configured !== '1') {
        return;
    }

    const endpoints = {
        auth: app.dataset.authUrl,
        logout: app.dataset.logoutUrl,
        commands: app.dataset.commandsUrl,
        execute: app.dataset.executeUrl,
        status: app.dataset.statusUrl,
    };

    const historyLimit = parseInt(app.dataset.historyLimit || '30', 10);
    const showQuickCommands = app.dataset.showQuickCommands === '1';

    // Ephemeral in-memory state only (never persisted to storage or cookies).
    let accessToken = null;
    let requestEpoch = 0;
    let allowedCommands = [];
    let commandHistory = [];
    let historyIndex = -1;
    let isExecuting = false;
    let activeSuggestionIndex = -1;
    let pendingConfirmation = null;

    // DOM Elements
    const authView = document.getElementById('iqa-auth-view');
    const consoleView = document.getElementById('iqa-console-view');
    const authForm = document.getElementById('iqa-auth-form');
    const passwordInput = document.getElementById('iqa-password-input');
    const togglePwBtn = document.getElementById('iqa-toggle-pw-btn');
    const unlockBtn = document.getElementById('iqa-unlock-btn');
    const authError = document.getElementById('iqa-auth-error');

    const metaEnv = document.getElementById('iqa-meta-env');
    const metaLaravel = document.getElementById('iqa-meta-laravel');
    const metaPhp = document.getElementById('iqa-meta-php');
    const prodWarning = document.getElementById('iqa-prod-warning');
    const consoleAlert = document.getElementById('iqa-console-alert');
    const lockBtn = document.getElementById('iqa-lock-btn');

    const commandForm = document.getElementById('iqa-command-form');
    const commandInput = document.getElementById('iqa-command-input');
    const runBtn = document.getElementById('iqa-run-btn');
    const autocompleteList = document.getElementById('iqa-autocomplete-list');
    const quickSection = document.getElementById('iqa-quick-section');
    const quickList = document.getElementById('iqa-quick-list');

    const terminalOutput = document.getElementById('iqa-terminal-output');
    const outputStatus = document.getElementById('iqa-output-status');
    const outputExit = document.getElementById('iqa-output-exit');
    const outputDuration = document.getElementById('iqa-output-duration');
    const truncatedNote = document.getElementById('iqa-truncated-note');
    const copyOutputBtn = document.getElementById('iqa-copy-output-btn');
    const clearOutputBtn = document.getElementById('iqa-clear-output-btn');

    const diagToggleBtn = document.getElementById('iqa-diag-toggle-btn');
    const diagCheckBtn = document.getElementById('iqa-diag-check-btn');
    const diagBody = document.getElementById('iqa-diag-body');
    const diagGrid = document.getElementById('iqa-diag-grid');

    const confirmDialog = document.getElementById('iqa-confirm-dialog');
    const confirmCommandEl = document.getElementById('iqa-confirm-command');

    function showAuthError(message) {
        authError.textContent = message;
        authError.hidden = false;
    }

    function clearAuthError() {
        authError.textContent = '';
        authError.hidden = true;
    }

    function showConsoleAlert(message) {
        consoleAlert.textContent = message;
        consoleAlert.hidden = false;
    }

    function clearConsoleAlert() {
        consoleAlert.textContent = '';
        consoleAlert.hidden = true;
    }

    function resetFrontendState(message) {
        requestEpoch++;
        accessToken = null;
        allowedCommands = [];
        commandHistory = [];
        historyIndex = -1;
        isExecuting = false;
        pendingConfirmation = null;

        if (confirmDialog && confirmDialog.open) {
            confirmDialog.returnValue = '';
            confirmDialog.close();
        }

        if (passwordInput) {
            passwordInput.value = '';
            passwordInput.type = 'password';
        }
        if (togglePwBtn) {
            togglePwBtn.setAttribute('aria-pressed', 'false');
            togglePwBtn.setAttribute('aria-label', 'Show password');
            togglePwBtn.textContent = 'Show';
        }
        if (commandInput) {
            commandInput.value = '';
        }
        if (quickList) {
            quickList.textContent = '';
        }
        if (quickSection) {
            quickSection.hidden = true;
        }
        if (diagGrid) {
            diagGrid.textContent = '';
        }
        if (diagBody) {
            diagBody.hidden = true;
        }
        if (diagToggleBtn) {
            diagToggleBtn.setAttribute('aria-expanded', 'false');
            diagToggleBtn.textContent = 'Details';
        }
        if (lockBtn) {
            lockBtn.hidden = true;
        }
        if (terminalOutput) {
            terminalOutput.textContent = 'Run an authorized Artisan command above to view output.';
        }
        if (outputStatus) {
            outputStatus.textContent = 'Ready';
            outputStatus.className = '';
        }
        if (outputExit) {
            outputExit.hidden = true;
            outputExit.textContent = '';
        }
        if (outputDuration) {
            outputDuration.hidden = true;
            outputDuration.textContent = '';
        }
        if (truncatedNote) {
            truncatedNote.hidden = true;
        }
        if (metaEnv) {
            metaEnv.textContent = '';
            metaEnv.hidden = true;
        }
        if (metaLaravel) {
            metaLaravel.textContent = '';
            metaLaravel.hidden = true;
        }
        if (metaPhp) {
            metaPhp.textContent = '';
            metaPhp.hidden = true;
        }
        if (prodWarning) {
            prodWarning.hidden = true;
        }

        clearConsoleAlert();
        closeAutocomplete();

        consoleView.hidden = true;
        authView.hidden = false;

        if (message) {
            showAuthError(message);
        } else {
            clearAuthError();
        }

        if (passwordInput) {
            passwordInput.focus();
        }
    }

    function unlockConsole(data) {
        accessToken = data.token;
        allowedCommands = Array.isArray(data.commands) ? data.commands : [];

        const meta = data.meta || {};
        if (metaEnv && meta.environment) {
            metaEnv.textContent = 'Env: ' + meta.environment;
            metaEnv.className = meta.is_production ? 'iqa-badge iqa-badge-prod' : 'iqa-badge';
            metaEnv.hidden = false;
        }
        if (metaLaravel && meta.laravel_version) {
            metaLaravel.textContent = 'Laravel ' + meta.laravel_version;
            metaLaravel.hidden = false;
        }
        if (metaPhp && meta.php_version) {
            metaPhp.textContent = 'PHP ' + meta.php_version;
            metaPhp.hidden = false;
        }
        if (prodWarning) {
            prodWarning.hidden = !meta.is_production;
        }

        if (showQuickCommands && quickSection && quickList) {
            quickList.textContent = '';
            const qCmds = Array.isArray(data.quick_commands) ? data.quick_commands : [];
            qCmds.forEach((cmd) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'iqa-quick-btn';
                btn.textContent = cmd;
                btn.addEventListener('click', () => {
                    commandInput.value = cmd;
                    closeAutocomplete();
                    commandInput.focus();
                });
                quickList.appendChild(btn);
            });
            quickSection.hidden = qCmds.length === 0;
        }

        clearAuthError();
        if (lockBtn) {
            lockBtn.hidden = false;
        }
        authView.hidden = true;
        consoleView.hidden = false;
        commandInput.focus();
    }

    async function apiFetch(url, options) {
        const headers = Object.assign({
            'Accept': 'application/json',
        }, options.headers || {});

        if (options.method === 'POST') {
            headers['Content-Type'] = 'application/json';
        }
        if (accessToken) {
            headers['Authorization'] = 'Bearer ' + accessToken;
        }

        const response = await fetch(url, Object.assign({}, options, {
            headers,
            credentials: 'same-origin',
        }));

        let payload = null;
        try {
            payload = await response.json();
        } catch (_) {
            payload = null;
        }

        return { response, payload };
    }

    // Password toggle
    if (togglePwBtn && passwordInput) {
        togglePwBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePwBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            togglePwBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            togglePwBtn.textContent = isHidden ? 'Hide' : 'Show';
        });
    }

    // Authentication submit
    if (authForm) {
        authForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (unlockBtn.disabled) {
                return;
            }

            const password = passwordInput.value;
            if (!password) {
                showAuthError('Please enter your access password.');
                return;
            }

            clearAuthError();
            unlockBtn.disabled = true;
            unlockBtn.textContent = 'Unlocking...';
            const epochAtStart = requestEpoch;

            try {
                const { response, payload } = await apiFetch(endpoints.auth, {
                    method: 'POST',
                    body: JSON.stringify({ password }),
                });

                passwordInput.value = '';

                if (epochAtStart !== requestEpoch) {
                    return;
                }

                if (response.ok && payload && payload.success && payload.token) {
                    unlockConsole(payload);
                    return;
                }

                showAuthError((payload && payload.message) || 'Authentication failed.');
            } catch (_) {
                passwordInput.value = '';
                showAuthError('Network error while authenticating. Please try again.');
            } finally {
                unlockBtn.disabled = false;
                unlockBtn.textContent = 'Unlock';
            }
        });
    }

    // Lock / Logout
    async function performLock() {
        const tokenToRevoke = accessToken;
        resetFrontendState();

        if (tokenToRevoke) {
            try {
                await fetch(endpoints.logout, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + tokenToRevoke,
                    },
                    body: JSON.stringify({}),
                    credentials: 'same-origin',
                    keepalive: true,
                });
            } catch (_) {
                // Best-effort revocation; server token still expires automatically.
            }
        }
    }

    if (lockBtn) {
        lockBtn.addEventListener('click', performLock);
    }

    // Command execution
    function setExecutingState(running) {
        isExecuting = running;
        runBtn.disabled = running;
        runBtn.textContent = running ? 'Running...' : 'Run';
        commandInput.readOnly = running;
    }

    function pushHistory(cmd) {
        if (commandHistory[commandHistory.length - 1] !== cmd) {
            commandHistory.push(cmd);
            if (commandHistory.length > historyLimit) {
                commandHistory.shift();
            }
        }
        historyIndex = commandHistory.length;
    }

    async function executeCommand(rawCommand, confirmationToken) {
        if (!accessToken || isExecuting) {
            return;
        }

        clearConsoleAlert();
        setExecutingState(true);
        const epochAtStart = requestEpoch;

        try {
            const body = { command: rawCommand };
            if (confirmationToken) {
                body.confirmation_token = confirmationToken;
            }

            const { response, payload } = await apiFetch(endpoints.execute, {
                method: 'POST',
                body: JSON.stringify(body),
            });

            if (epochAtStart !== requestEpoch) {
                return;
            }

            if (response.status === 401) {
                resetFrontendState((payload && payload.message) || 'Session expired. Enter your password again.');
                return;
            }

            if (response.status === 409 && payload && payload.code === 'CONFIRMATION_REQUIRED') {
                pendingConfirmation = {
                    command: rawCommand,
                    token: payload.confirmation_token,
                };
                confirmCommandEl.textContent = 'php artisan ' + rawCommand;
                confirmDialog.returnValue = '';
                confirmDialog.showModal();
                return;
            }

            if (!response.ok) {
                showConsoleAlert((payload && payload.message) || 'Command request failed (HTTP ' + response.status + ').');
                return;
            }

            pushHistory(rawCommand);

            const exitCode = payload.exit_code ?? 0;
            const durationMs = payload.duration_ms ?? 0;
            const headerLine = '$ php artisan ' + (payload.command || rawCommand) + '\n\n';
            const bodyText = payload.output ? payload.output : '(no output)';

            terminalOutput.textContent = headerLine + bodyText;
            terminalOutput.scrollTop = terminalOutput.scrollHeight;

            outputStatus.textContent = payload.success ? 'Success' : 'Failed';
            outputStatus.className = payload.success ? 'iqa-status-ok' : 'iqa-status-fail';

            outputExit.textContent = 'Exit code: ' + exitCode;
            outputExit.hidden = false;

            outputDuration.textContent = 'Duration: ' + durationMs + ' ms';
            outputDuration.hidden = false;

            truncatedNote.hidden = !payload.truncated;
        } catch (_) {
            if (epochAtStart === requestEpoch) {
                showConsoleAlert('Network connection failed. The command may still have executed on the server before retrying.');
            }
        } finally {
            if (epochAtStart === requestEpoch) {
                setExecutingState(false);
            }
        }
    }

    if (confirmDialog) {
        confirmDialog.addEventListener('close', () => {
            const choice = confirmDialog.returnValue;
            confirmDialog.returnValue = '';
            const pending = pendingConfirmation;
            pendingConfirmation = null;

            if (choice === 'confirm' && pending) {
                executeCommand(pending.command, pending.token);
            }
        });
    }

    if (commandForm) {
        commandForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (autocompleteList && !autocompleteList.hidden && activeSuggestionIndex >= 0) {
                return;
            }
            const cmd = commandInput.value.trim();
            if (!cmd) {
                return;
            }
            closeAutocomplete();
            executeCommand(cmd, null);
        });
    }

    // Autocomplete & History keyboard navigation
    function closeAutocomplete() {
        if (!autocompleteList) {
            return;
        }
        autocompleteList.hidden = true;
        autocompleteList.textContent = '';
        activeSuggestionIndex = -1;
        commandInput.setAttribute('aria-expanded', 'false');
    }

    function renderAutocomplete(query) {
        const trimmed = query.trim().toLowerCase();
        if (!trimmed || trimmed.includes(' ')) {
            closeAutocomplete();
            return;
        }

        const matches = allowedCommands
            .filter((cmd) => cmd.toLowerCase().includes(trimmed))
            .slice(0, 10);

        if (matches.length === 0) {
            closeAutocomplete();
            return;
        }

        autocompleteList.textContent = '';
        activeSuggestionIndex = -1;

        matches.forEach((cmd, idx) => {
            const li = document.createElement('li');
            li.className = 'iqa-autocomplete-item';
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', 'false');
            li.textContent = cmd;
            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                commandInput.value = cmd;
                closeAutocomplete();
                commandInput.focus();
            });
            autocompleteList.appendChild(li);
        });

        autocompleteList.hidden = false;
        commandInput.setAttribute('aria-expanded', 'true');
    }

    function updateActiveSuggestion(items) {
        items.forEach((item, idx) => {
            item.setAttribute('aria-selected', idx === activeSuggestionIndex ? 'true' : 'false');
        });
    }

    if (commandInput) {
        commandInput.addEventListener('input', () => {
            renderAutocomplete(commandInput.value);
        });

        commandInput.addEventListener('keydown', (e) => {
            if (e.isComposing) {
                return;
            }

            const suggestionsOpen = autocompleteList && !autocompleteList.hidden;
            const items = suggestionsOpen ? Array.from(autocompleteList.children) : [];

            if (suggestionsOpen) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeSuggestionIndex = (activeSuggestionIndex + 1) % items.length;
                    updateActiveSuggestion(items);
                    return;
                }
                if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeSuggestionIndex = activeSuggestionIndex <= 0 ? items.length - 1 : activeSuggestionIndex - 1;
                    updateActiveSuggestion(items);
                    return;
                }
                if (e.key === 'Enter' && activeSuggestionIndex >= 0) {
                    e.preventDefault();
                    commandInput.value = items[activeSuggestionIndex].textContent;
                    closeAutocomplete();
                    return;
                }
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeAutocomplete();
                    return;
                }
            }

            if (e.key === 'ArrowUp' && commandHistory.length > 0) {
                e.preventDefault();
                historyIndex = Math.max(0, historyIndex - 1);
                commandInput.value = commandHistory[historyIndex] || '';
            } else if (e.key === 'ArrowDown' && commandHistory.length > 0) {
                e.preventDefault();
                historyIndex = Math.min(commandHistory.length, historyIndex + 1);
                commandInput.value = historyIndex < commandHistory.length ? commandHistory[historyIndex] : '';
            }
        });

        commandInput.addEventListener('blur', () => {
            setTimeout(closeAutocomplete, 120);
        });
    }

    // Copy & Clear output
    if (copyOutputBtn) {
        copyOutputBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(terminalOutput.textContent || '');
            } catch (_) {
                // Ignore clipboard errors in restricted contexts.
            }
        });
    }

    if (clearOutputBtn) {
        clearOutputBtn.addEventListener('click', () => {
            terminalOutput.textContent = '';
            outputStatus.textContent = 'Ready';
            outputStatus.className = '';
            outputExit.hidden = true;
            outputDuration.hidden = true;
            truncatedNote.hidden = true;
        });
    }

    // Recovery Diagnostics
    function renderDiagnostics(diag) {
        if (!diagGrid || !diag) {
            return;
        }

        const entries = [
            ['Laravel version', diag.laravel_version],
            ['PHP version', diag.php_version],
            ['Environment', diag.environment],
            ['Config cached', diag.config_cached ? 'Yes' : 'No'],
            ['Routes cached', diag.routes_cached ? 'Yes' : 'No'],
            ['Maintenance mode', diag.maintenance_mode ? 'Enabled' : 'Disabled'],
            ['Session driver', diag.session_driver],
            ['Cache driver', diag.cache_driver],
            ['Queue driver', diag.queue_driver],
            ['Package storage', diag.package_storage],
            ['Database connection', diag.database_connection],
            ['Sessions table', diag.sessions_table],
            ['Cache table', diag.cache_table],
            ['Jobs table', diag.jobs_table],
        ];

        diagGrid.textContent = '';
        entries.forEach(([label, val]) => {
            const card = document.createElement('div');
            card.className = 'iqa-diag-item';
            const k = document.createElement('span');
            k.className = 'iqa-diag-key';
            k.textContent = label;
            const v = document.createElement('span');
            v.className = 'iqa-diag-val';
            v.textContent = String(val ?? 'Unknown');
            card.appendChild(k);
            card.appendChild(v);
            diagGrid.appendChild(card);
        });

        diagBody.hidden = false;
        if (diagToggleBtn) {
            diagToggleBtn.setAttribute('aria-expanded', 'true');
            diagToggleBtn.textContent = 'Hide';
        }
    }

    if (diagToggleBtn && diagBody) {
        diagToggleBtn.addEventListener('click', () => {
            const willOpen = diagBody.hidden;
            diagBody.hidden = !willOpen;
            diagToggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            diagToggleBtn.textContent = willOpen ? 'Hide' : 'Details';
        });
    }

    if (diagCheckBtn) {
        diagCheckBtn.addEventListener('click', async () => {
            if (!accessToken) {
                return;
            }
            const epochAtStart = requestEpoch;
            diagCheckBtn.disabled = true;
            diagCheckBtn.textContent = 'Checking...';

            try {
                const { response, payload } = await apiFetch(endpoints.status + '?check_db=1', {
                    method: 'GET',
                });

                if (epochAtStart !== requestEpoch) {
                    return;
                }

                if (response.status === 401) {
                    resetFrontendState((payload && payload.message) || 'Enter your password again.');
                    return;
                }

                if (response.ok && payload && payload.diagnostics) {
                    renderDiagnostics(payload.diagnostics);
                }
            } catch (_) {
                showConsoleAlert('Unable to check application status.');
            } finally {
                diagCheckBtn.disabled = false;
                diagCheckBtn.textContent = 'Check application status';
            }
        });
    }

    // Handle browser navigation / bfcache restoration
    window.addEventListener('pagehide', () => {
        if (accessToken) {
            performLock();
        } else {
            resetFrontendState();
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            resetFrontendState();
        }
    });
})();
</script>

