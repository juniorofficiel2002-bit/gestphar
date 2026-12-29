(function () {

    'use strict';

    const themeKey = 'gestphar-auth-theme';

    // ============================================
    // INITIALISATION DU THEME
    // ============================================

    function initializeTheme() {

        let theme = null;

        try {

            theme = localStorage.getItem(themeKey);

        } catch (error) {

            // Stockage local indisponible.

        }

        const dark = theme === 'dark' ||

            (
                theme !== 'light' &&
                window.matchMedia(
                    '(prefers-color-scheme: dark)'
                ).matches
            );

        document.documentElement.classList.toggle(
            'dark',
            dark
        );
    }

    initializeTheme();

    // ============================================
    // CHANGEMENT DE THEME
    // ============================================

    document.addEventListener('click', function (event) {

        const button = event.target.closest(
            '[data-gp-theme]'
        );

        if (!button) {
            return;
        }

        const dark =
            document.documentElement.classList.toggle(
                'dark'
            );

        button.setAttribute(
            'aria-pressed',
            String(dark)
        );

        try {

            localStorage.setItem(
                themeKey,
                dark ? 'dark' : 'light'
            );

        } catch (error) {

            // Le thème reste applicable.

        }
    });

    // ============================================
    // AFFICHAGE DES MOTS DE PASSE
    // ============================================

    document.addEventListener('click', function (event) {

        const button = event.target.closest(
            '[data-gp-password-toggle]'
        );

        if (!button) {
            return;
        }

        const input = document.getElementById(
            button.dataset.gpPasswordToggle
        );

        if (!input) {
            return;
        }

        const visible = input.type === 'password';

        input.type = visible
            ? 'text'
            : 'password';

        button.textContent = visible

            ? button.dataset.hideLabel

            : button.dataset.showLabel;

        button.setAttribute(
            'aria-pressed',
            String(visible)
        );
    });

    // ============================================
    // SOUMISSION DES FORMULAIRES HTML
    // ============================================

    document.addEventListener('submit', function (event) {

        const form = event.target;

        if (
            !(form instanceof HTMLFormElement) ||

            !form.matches('[data-gp-auth-form]') ||

            event.defaultPrevented
        ) {
            return;
        }

        if (form.dataset.submitting === 'true') {

            event.preventDefault();

            return;
        }

        const button = form.querySelector(
            '[data-gp-submit]'
        );

        if (!button) {
            return;
        }

        form.dataset.submitting = 'true';

        button.disabled = true;

        button.classList.add('loading');

        button.setAttribute(
            'aria-busy',
            'true'
        );

        const label = button.querySelector(
            '[data-gp-submit-label]'
        );

        if (label) {

            label.dataset.originalText =
                label.textContent.trim();

            label.textContent =
                button.dataset.loadingLabel ||
                label.textContent;
        }
    });

    // ============================================
    // REINITIALISATION DES BOUTONS
    // ============================================

    function resetForms() {

        document.querySelectorAll(
            '[data-gp-auth-form]'
        ).forEach(function (form) {

            delete form.dataset.submitting;

            const button = form.querySelector(
                '[data-gp-submit]'
            );

            if (!button) {
                return;
            }

            button.disabled = false;

            button.classList.remove('loading');

            button.removeAttribute('aria-busy');

            const label = button.querySelector(
                '[data-gp-submit-label]'
            );

            if (
                label &&
                label.dataset.originalText
            ) {

                label.textContent =
                    label.dataset.originalText;

                delete label.dataset.originalText;
            }
        });
    }

    window.addEventListener(
        'pageshow',
        resetForms
    );

    document.addEventListener(
        'DOMContentLoaded',
        function () {

            document.querySelectorAll(
                '[data-gp-theme]'
            ).forEach(function (button) {

                button.setAttribute(
                    'aria-pressed',
                    String(
                        document.documentElement
                            .classList.contains('dark')
                    )
                );
            });
        }
    );

})();