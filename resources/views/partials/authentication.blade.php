<section id="iqa-auth-view" class="iqa-card" aria-labelledby="iqa-auth-heading">
    <div class="iqa-brand">
        <div class="iqa-brand-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="4 17 10 11 4 5"></polyline>
                <line x1="12" y1="19" x2="20" y2="19"></line>
            </svg>
        </div>
        <h1 id="iqa-auth-heading" class="iqa-title">{{ $ui['title'] }}</h1>
        <p class="iqa-subtitle">{{ $ui['description'] }}</p>
    </div>

    <div id="iqa-auth-error" class="iqa-alert iqa-alert-danger" role="alert" hidden></div>

    <form id="iqa-auth-form" method="post" action="{{ $routes['authenticate'] }}">
        <div class="iqa-form-group">
            <label for="iqa-password-input" class="iqa-label">Enter your access password</label>
            <div class="iqa-password-wrap">
                <input
                    id="iqa-password-input"
                    name="password"
                    type="password"
                    class="iqa-input"
                    autocomplete="current-password"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="done"
                    required
                    autofocus
                >
                <button
                    id="iqa-toggle-pw-btn"
                    type="button"
                    class="iqa-toggle-pw"
                    aria-pressed="false"
                    aria-label="Show password">
                    Show
                </button>
            </div>
        </div>

        <button id="iqa-unlock-btn" type="submit" class="iqa-btn iqa-btn-primary iqa-btn-block">
            Unlock
        </button>
    </form>

    <p class="iqa-note">
        Access is temporary for this page. Refreshing or closing this page will require you to enter your password again.
    </p>
</section>

