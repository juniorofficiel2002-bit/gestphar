(() => {
    const KEY = 'gestphar_privacy_preferences';
    const VERSION = 1;
    const DURATION = 180 * 24 * 60 * 60 * 1000;

    const banner = document.getElementById('gp-cookie-banner');
    const dialog = document.getElementById('gp-cookie-dialog');

    if (!banner || !dialog) return;

    let memoryChoice = null;

    function readChoice() {
        try {
            const saved = JSON.parse(localStorage.getItem(KEY));

            if (
                saved &&
                saved.version === VERSION &&
                saved.necessary === true &&
                saved.optional === false &&
                Number.isFinite(saved.expiresAt) &&
                saved.expiresAt > Date.now()
            ) {
                return saved;
            }
        } catch (_) {}

        return memoryChoice;
    }

    function saveChoice() {
        const choice = {
            version: VERSION,
            necessary: true,
            optional: false,
            recordedAt: Date.now(),
            expiresAt: Date.now() + DURATION
        };

        memoryChoice = choice;

        try {
            localStorage.setItem(KEY, JSON.stringify(choice));
        } catch (_) {}

        banner.hidden = true;

        if (dialog.open) {
            dialog.close();
        }
    }

    function openPreferences() {
        if (!dialog.open) {
            dialog.showModal();
        }
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-cookie-action]');

        if (!button) return;

        switch (button.dataset.cookieAction) {
            case 'necessary':
                saveChoice();
                break;

            case 'customize':
                openPreferences();
                break;

            case 'close':
                if (dialog.open) dialog.close();
                break;
        }
    });

    window.addEventListener('storage', event => {
        if (event.key === KEY) {
            banner.hidden = Boolean(readChoice());
        }
    });

    window.addEventListener('pageshow', () => {
        banner.hidden = Boolean(readChoice());
    });

    banner.hidden = Boolean(readChoice());
})();