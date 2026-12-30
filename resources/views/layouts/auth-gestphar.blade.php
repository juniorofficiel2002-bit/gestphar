<!DOCTYPE html>

<html lang="{{ app()->getLocale() }}">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="theme-color"
          content="#047857">

    <meta name="robots"
          content="noindex, nofollow">

    <meta name="referrer"
          content="no-referrer">

    @php

        $fr = app()->getLocale() !== 'en';

        $tr = fn ($french, $english) =>
            $fr ? $french : $english;

        $isAdminAuth =
            trim($__env->yieldContent('admin-auth')) === 'true'
            || request()->is('admin/login');

    @endphp

    <title>

        @yield('title') | GESTPHAR

    </title>

    <link
        rel="icon"
        type="image/png"
        href="{{ \App\Models\Setting::portalImage('site_favicon_url') }}"
    >

    {{-- AUTHENTIFICATION --}}

    <script
        src="{{ asset('js/gestphar-auth.js') }}"
    ></script>

    <link
        rel="stylesheet"
        href="{{ asset('css/gestphar-auth.css') }}"
    >

    {{-- TRANSITIONS GLOBALES --}}

    <x-gestphar-transition-assets />

    @stack('styles')

    <style id="GB03-V4-AUTH">
.gestphar-auth .gp-auth-layout {display:flex!important; flex-direction:column!important; min-height:100vh; min-height:100dvh; height:auto!important; background:linear-gradient(rgba(4,120,87,.78),rgba(4,120,87,.78)),url("{{ asset('images/background.jpg') }}") center/cover no-repeat;}
.gestphar-auth .gp-auth-brand {display:none!important;}
.gestphar-auth .gp-auth-panel {display:flex!important; flex-direction:column!important; width:100%!important; max-width:none!important; min-height:100vh; min-height:100dvh; background:transparent!important; padding:clamp(12px,3vw,32px)!important; box-sizing:border-box;}
.gestphar-auth .gp-auth-content {width:100%!important; max-width:460px!important; margin:auto!important; padding:clamp(18px,4vw,32px)!important; box-sizing:border-box; border-radius:20px; background:var(--gp-login-card,#fff); color:var(--auth-text,var(--gp-login-text,#172b24)); box-shadow:0 12px 40px #003c2933;}
.gestphar-auth .gp-mobile-logo {display:flex!important; flex-direction:column; align-items:center; justify-content:center; gap:8px; margin:0 auto 18px!important; color:inherit;}
.gestphar-auth .gp-mobile-logo img {width:76px; height:76px; object-fit:contain;}
.gestphar-auth .gp-auth-topbar,.gestphar-auth .gp-auth-footer {color:white!important;}
.gestphar-auth .gp-back-link {color:white!important;}
html.dark,html[data-theme="dark"],body.dark,body[data-theme="dark"] {--gp-login-card:#14251f;--gp-login-text:#f0fdf4;}
@media(max-width:480px){.gestphar-auth .gp-form-options{flex-wrap:wrap;gap:10px;}.gestphar-auth .gp-auth-content{max-width:100%!important;}}
</style>

    <style id="gp-responsive-v20g">
        @media (max-width: 767px) {
            main { min-width: 0; max-width: 100%; }
            main img, main video { max-width: 100%; height: auto; }
            main iframe { max-width: 100%; }
            main input:not([type=checkbox]):not([type=radio]), main select, main textarea { max-width: 100%; min-width: 0; font-size: 16px; }
            main pre { max-width: 100%; overflow-x: auto; }
            main p, main h1, main h2, main h3, main td { overflow-wrap: anywhere; }
            #mobile-menu { max-height: 75vh; max-height: 75dvh; overflow-y: auto; overscroll-behavior: contain; }
            .gp-auth-content { min-width: 0; overflow-wrap: anywhere; }
            .gp-auth-panel { padding-bottom: max(12px, env(safe-area-inset-bottom)) !important; }
        }
        @media (pointer: coarse) {
            main button, main input[type=submit] { min-height: 44px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/gestphar-responsive.css') }}">
<style>img{max-width:100%;object-fit:contain} footer img{max-width:100%;max-height:36px;width:auto;height:auto} .gp-break-content{overflow-wrap:anywhere} @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}}</style>
    <link rel="stylesheet"
          href="{{ asset('css/gp-render-stability.css') }}">
</head>

<body class="gestphar-auth">

    <x-gestphar-transition />

    <main class="gp-auth-layout">

        {{-- =====================================
             IDENTITE GESTPHAR
        ====================================== --}}

        <aside class="gp-auth-brand">

            {{-- LOGO ADMIN NON CLIQUABLE --}}

            @if($isAdminAuth)

                <div class="gp-brand-logo">

                    <span class="gp-logo-box">

                        <img
                            src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                            alt=""
                        >

                    </span>

                    <span class="gp-brand-name">

                        GESTPHAR

                    </span>

                </div>

            @else

                {{-- LOGO CLIENT CLIQUABLE --}}

                <a
                    href="{{ route('home') }}"
                    class="gp-brand-logo"
                >

                    <span class="gp-logo-box">

                        <img
                            src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                            alt=""
                        >

                    </span>

                    <span class="gp-brand-name">

                        GESTPHAR

                    </span>

                </a>

            @endif

            {{-- =================================
                 PRESENTATION
            ================================== --}}

            <div class="gp-brand-content">

                <span class="gp-brand-badge">

                    {{ $isAdminAuth

                        ? $tr(
                            'Administration',
                            'Administration'
                        )

                        : $tr(
                            'Gestion pharmaceutique',
                            'Pharmacy management'
                        )

                    }}

                </span>

                <h2>

                    {{ $tr(
                        'Votre pharmacie, simplement.',
                        'Your pharmacy, simplified.'
                    ) }}

                </h2>

                <p>

                    @if($isAdminAuth)

                        {{ $tr(
                            'Gérez votre plateforme GESTPHAR depuis votre espace administratif sécurisé.',
                            'Manage your GESTPHAR platform from your secure administration area.'
                        ) }}

                    @else

                        {{ $tr(
                            'Retrouvez vos licences, vos commandes et votre assistance dans votre espace GESTPHAR.',
                            'Access your licenses, orders and support from your GESTPHAR account.'
                        ) }}

                    @endif

                </p>

                {{-- FONCTIONNALITES --}}

                @php

                    $features = $isAdminAuth

                        ? [

                            $tr(
                                'Gestion administrative',
                                'Administration management'
                            ),

                            $tr(
                                'Gestion commerciale',
                                'Commercial management'
                            ),

                            $tr(
                                'Supervision et sécurité',
                                'Monitoring and security'
                            ),

                        ]

                        : [

                            $tr(
                                'Gestion des licences',
                                'License management'
                            ),

                            $tr(
                                'Suivi des commandes',
                                'Order tracking'
                            ),

                            $tr(
                                'Assistance et support',
                                'Customer support'
                            ),

                        ];

                @endphp

                <div class="gp-brand-features">

                    @foreach($features as $feature)

                        <div class="gp-brand-feature">

                            <span
                                class="gp-feature-icon"
                                aria-hidden="true"
                            >

                                &#10003;

                            </span>

                            {{ $feature }}

                        </div>

                    @endforeach

                </div>

            </div>

            {{-- PIED DE PAGE GAUCHE --}}

            <div class="gp-brand-footer">

                GESTPHAR —

                {{ $tr(
                    'Votre partenaire au quotidien.',
                    'Your everyday partner.'
                ) }}

            </div>

        </aside>

        {{-- =====================================
             PANNEAU PRINCIPAL
        ====================================== --}}

        <section class="gp-auth-panel">

            <header class="gp-auth-topbar">

                {{-- RETOUR ACCUEIL CLIENT UNIQUEMENT --}}

                @unless($isAdminAuth)

                    <a
                        href="{{ route('home') }}"
                        class="gp-back-link"
                    >

                        <span aria-hidden="true">

                            &#8592;

                        </span>

                        {{ $tr(
                            'Accueil',
                            'Home'
                        ) }}

                    </a>

                @else

                    {{-- Maintenir l'alignement --}}

                    <span aria-hidden="true"></span>

                @endunless

                {{-- PREFERENCES --}}

                <div class="gp-auth-preferences">

                    {{-- =================================
                         LANGUES
                    ================================== --}}

                    <nav
                        class="gp-language-switch"
                        aria-label="{{ $tr(
                            'Langue',
                            'Language'
                        ) }}"
                    >

                        <a
                            href="{{ route('locale.switch', 'fr') }}"
                            lang="fr"
                            class="{{ $fr ? 'active' : '' }}"
                            @if($fr)
                                aria-current="true"
                            @endif
                        >

                            FR

                        </a>

                        <a
                            href="{{ route('locale.switch', 'en') }}"
                            lang="en"
                            class="{{ !$fr ? 'active' : '' }}"
                            @if(!$fr)
                                aria-current="true"
                            @endif
                        >

                            EN

                        </a>

                    </nav>

                    {{-- =================================
                         MODE CLAIR / SOMBRE
                    ================================== --}}

                    <button
                        type="button"
                        class="gp-theme-button"
                        data-gp-theme
                        aria-label="{{ $tr(
                            'Changer le thème',
                            'Change theme'
                        ) }}"
                    >

                        {{-- LUNE --}}

                        <svg
                            class="gp-moon-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M20.9 13.35A9 9 0 0 1 10.65 3.1 9 9 0 1 0 20.9 13.35Z"
                            />

                        </svg>

                        {{-- SOLEIL --}}

                        <svg
                            class="gp-sun-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >

                            <circle
                                cx="12"
                                cy="12"
                                r="4"
                            />

                            <path
                                stroke-linecap="round"
                                d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"
                            />

                        </svg>

                    </button>

                </div>

            </header>

            {{-- =================================
                 CONTENU
            ================================== --}}

            <div class="gp-auth-content">

                {{-- LOGO MOBILE --}}

                <div class="gp-mobile-logo">

                    <img
                        src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                        alt=""
                    >

                    <span>

                        GESTPHAR

                    </span>

                </div>

                {{-- FORMULAIRE --}}

                @yield('content')

            </div>

            {{-- =================================
                 PIED DE PAGE
            ================================== --}}

            <footer class="gp-auth-footer">

                &copy; {{ date('Y') }} GESTPHAR.

                {{ $tr(
                    'Tous droits réservés.',
                    'All rights reserved.'
                ) }}

            </footer>

        </section>

    </main>
    @include('components.gp-footer')

    @stack('scripts')

@include('components.gp-cookie-consent')

</body>

</html>