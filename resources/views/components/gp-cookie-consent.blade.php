@php
    $cookieFr = app()->getLocale() !== 'en';

    $cookieTr = fn ($fr, $en) =>
        $cookieFr ? $fr : $en;
@endphp

<link rel="stylesheet"
      href="{{ asset('css/gp-cookie-consent.css') }}">

<section id="gp-cookie-banner"
         class="gp-cookie-banner"
         aria-labelledby="gp-cookie-title"
         hidden>

    <div class="gp-cookie-heading">

        <span class="gp-cookie-icon" aria-hidden="true">

            <svg width="25" height="25"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7">

                <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                <path d="m9 12 2 2 4-4"/>

            </svg>

        </span>

        <div>

            <span class="gp-cookie-brand">
                GESTPHAR
            </span>

            <h2 id="gp-cookie-title">
                {{ $cookieTr(
                    'Votre confidentialité',
                    'Your privacy'
                ) }}
            </h2>

        </div>

    </div>

    <p class="gp-cookie-description">

        {{ $cookieTr(
            'Nous utilisons des cookies et des technologies de stockage nécessaires au fonctionnement du site, à la sécurité et à la gestion de votre session. Vous pouvez consulter et enregistrer vos préférences.',
            'We use cookies and storage technologies necessary for website functionality, security and session management. You can review and save your preferences.'
        ) }}

    </p>

    <div class="gp-cookie-actions">

        <button type="button"
                data-cookie-action="necessary">

            {{ $cookieTr(
                'Cookies nécessaires uniquement',
                'Necessary cookies only'
            ) }}

        </button>

        <button type="button"
                data-cookie-action="customize">

            {{ $cookieTr(
                'Mes préférences',
                'My preferences'
            ) }}

        </button>

    </div>

</section>

<dialog id="gp-cookie-dialog"
        class="gp-cookie-dialog"
        aria-labelledby="gp-cookie-dialog-title">

    <div class="gp-cookie-dialog-header">

        <h2 id="gp-cookie-dialog-title">

            {{ $cookieTr(
                'Préférences de confidentialité',
                'Privacy preferences'
            ) }}

        </h2>

        <button type="button"
                data-cookie-action="close"
                aria-label="{{ $cookieTr('Fermer', 'Close') }}">

            &times;

        </button>

    </div>

    <p>

        {{ $cookieTr(
            'Vous pouvez gérer vos préférences sans interrompre votre navigation.',
            'You can manage your preferences without interrupting your browsing.'
        ) }}

    </p>

    <div class="gp-cookie-category">

        <div class="gp-cookie-category-title">

            <strong>
                {{ $cookieTr(
                    'Cookies strictement nécessaires',
                    'Strictly necessary cookies'
                ) }}
            </strong>

            <span class="gp-cookie-required">

                {{ $cookieTr(
                    'Toujours actifs',
                    'Always active'
                ) }}

            </span>

        </div>

        <p>

            {{ $cookieTr(
                'Ils permettent notamment de maintenir votre session, de protéger les formulaires et de mémoriser votre choix de confidentialité.',
                'They help maintain your session, protect forms and remember your privacy choice.'
            ) }}

        </p>

    </div>

    <div class="gp-cookie-category">

        <strong>

            {{ $cookieTr(
                'Cookies facultatifs',
                'Optional cookies'
            ) }}

        </strong>

        <p>

            {{ $cookieTr(
                'Aucun consentement facultatif supplémentaire ne vous est demandé dans cette version du centre de préférences.',
                'No additional optional consent is requested in this version of the preference centre.'
            ) }}

        </p>

    </div>

    <div class="gp-cookie-actions">

        <button type="button"
                data-cookie-action="necessary">

            {{ $cookieTr(
                'Enregistrer mes préférences',
                'Save my preferences'
            ) }}

        </button>

    </div>

<a href="{{ route('gp.legal.index') }}"
   class="gp-cookie-footer-link">

    {{ $cookieTr(
        'Consulter nos informations lÃ©gales',
        'Read our legal information'
    ) }}

</a>

</dialog>

<script src="{{ asset('js/gp-cookie-consent.js') }}"
        defer></script>