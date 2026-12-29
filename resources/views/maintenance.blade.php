<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#10b981">
    <meta name="robots" content="noindex, nofollow">

    @php
        $isFrench = app()->getLocale() !== 'en';
    @endphp

    <title>
        {{ $isFrench ? 'Maintenance en cours' : 'Maintenance in progress' }} - GESTPHAR
    </title>

    <link rel="icon" type="image/png" href="{{ \App\Models\Setting::portalImage('site_favicon_url') }}">

    <script>
        if (@json(auth()->user()?->theme === 'dark')) {
            document.documentElement.classList.add('dark');
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#10b981',
                        secondary: '#059669',
                        dark: '#0f172a'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

</head>

<body class="relative isolate min-h-screen flex flex-col
             bg-slate-50 dark:bg-gray-900 font-sans antialiased
             text-slate-900 dark:text-white">

    <!-- Arrière-plan décoratif -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none"
         aria-hidden="true">

        <div class="absolute -top-40 -right-40 w-96 h-96
                    rounded-full bg-primary/10 blur-3xl">
        </div>

        <div class="absolute -bottom-40 -left-40 w-96 h-96
                    rounded-full bg-primary/10 blur-3xl">
        </div>

    </div>

    <!-- En-tête -->
    <header class="w-full max-w-7xl mx-auto px-5 sm:px-8 py-6">

        <div class="flex items-center justify-between gap-4">

            <!-- Logo -->
            <div class="flex items-center gap-3">

                <img
                    src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                    alt="GESTPHAR"
                    class="h-10 sm:h-12 w-auto"
                >

                <span class="text-xl sm:text-2xl font-extrabold tracking-tight">

                    GEST<span class="text-primary">PHAR</span>

                </span>

            </div>

            <!-- Sélecteur de langue -->
            <div class="inline-flex items-center gap-1 p-1
                        bg-white dark:bg-gray-800
                        border border-slate-200 dark:border-gray-700
                        rounded-xl shadow-sm">

                <a href="{{ route('locale.switch', 'fr') }}"
                   lang="fr"
                   class="px-3 sm:px-4 py-2 rounded-lg text-xs
                          font-bold transition
                          {{ $isFrench
                              ? 'bg-primary text-white'
                              : 'text-gray-500 dark:text-gray-400 hover:text-primary' }}">

                    FR

                </a>

                <a href="{{ route('locale.switch', 'en') }}"
                   lang="en"
                   class="px-3 sm:px-4 py-2 rounded-lg text-xs
                          font-bold transition
                          {{ !$isFrench
                              ? 'bg-primary text-white'
                              : 'text-gray-500 dark:text-gray-400 hover:text-primary' }}">

                    EN

                </a>

            </div>

        </div>

    </header>

    <!-- Contenu principal -->
    <main class="flex-1 flex items-center justify-center px-4 py-12">

        <div class="w-full max-w-xl">

            <div class="relative overflow-hidden bg-white
                        dark:bg-gray-800 rounded-3xl
                        border border-slate-200 dark:border-gray-700
                        shadow-xl shadow-slate-200/50 dark:shadow-none">

                <!-- Bordure supérieure -->
                <div class="h-1.5 bg-gradient-to-r
                            from-emerald-400 via-primary to-teal-500">
                </div>

                <div class="p-6 sm:p-12 text-center">

                    <!-- Icône de maintenance -->
                    <div class="relative w-28 h-28 mx-auto mb-8">

                        <div class="absolute inset-0 rounded-3xl
                                    bg-primary/10 rotate-6">
                        </div>

                        <div class="relative w-full h-full
                                    rounded-3xl bg-emerald-50
                                    dark:bg-emerald-900/30
                                    text-primary flex items-center
                                    justify-center border
                                    border-emerald-100
                                    dark:border-emerald-800">

                            <svg class="w-14 h-14"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.5"
                                 aria-hidden="true">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M14.7 6.3a1 1 0 0 0 0 1.4
                                         l1.6 1.6a1 1 0 0 0 1.4 0
                                         l3.1-3.1a6 6 0 0 1-7.9 7.9
                                         l-6.5 6.5a2.1 2.1 0 0 1-3-3
                                         l6.5-6.5a6 6 0 0 1 7.9-7.9z"/>

                            </svg>

                        </div>

                    </div>

                    <!-- Indicateur de statut -->
                    <div class="inline-flex items-center gap-2
                                px-4 py-2 rounded-full
                                bg-amber-50 dark:bg-amber-900/20
                                text-amber-700 dark:text-amber-400
                                text-xs font-bold mb-6">

                        <span class="relative flex h-2.5 w-2.5">

                            <span class="absolute inline-flex h-full w-full
                                         rounded-full bg-amber-400
                                         opacity-75 motion-safe:animate-ping">
                            </span>

                            <span class="relative inline-flex rounded-full
                                         h-2.5 w-2.5 bg-amber-500">
                            </span>

                        </span>

                        {{ $isFrench
                            ? 'Service temporairement indisponible'
                            : 'Service temporarily unavailable' }}

                    </div>

                    <!-- Titre -->
                    <h1 class="text-3xl sm:text-4xl font-extrabold
                               tracking-tight mb-5">

                        {{ $isFrench
                            ? 'Maintenance en cours'
                            : 'Maintenance in progress' }}

                    </h1>

                    <!-- Message personnalisé depuis Filament -->
                    <p class="text-sm sm:text-base leading-relaxed
                              text-gray-500 dark:text-gray-400
                              whitespace-pre-line break-words">

                        {{ $message }}

                    </p>

                    <!-- Message complémentaire -->
                    <div class="mt-8 p-5 rounded-2xl
                                bg-slate-50 dark:bg-gray-900
                                border border-slate-100
                                dark:border-gray-700">

                        <p class="text-sm font-semibold
                                  text-slate-700 dark:text-gray-200 mb-2">

                            {{ $isFrench
                                ? 'Nous vous remercions pour votre patience.'
                                : 'Thank you for your patience.' }}

                        </p>

                        <p class="text-xs sm:text-sm text-gray-500
                                  dark:text-gray-400 leading-relaxed">

                            {{ $isFrench
                                ? 'Veuillez réessayer dans quelques instants.'
                                : 'Please try again shortly.' }}

                        </p>

                    </div>

                    <!-- Bouton actualiser -->
                    <button
                        type="button"
                        onclick="window.location.reload()"
                        class="mt-8 w-full sm:w-auto inline-flex
                               items-center justify-center gap-3
                               bg-primary text-white px-7 py-3.5
                               rounded-xl font-bold text-sm
                               hover:bg-secondary transition
                               shadow-lg shadow-primary/20
                               focus-visible:outline-none
                               focus-visible:ring-2
                               focus-visible:ring-primary
                               focus-visible:ring-offset-2">

                        <svg class="w-5 h-5"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M20 11a8 8 0 1 0-2 6
                                     M20 4v7h-7"/>

                        </svg>

                        {{ $isFrench
                            ? 'Actualiser la page'
                            : 'Refresh page' }}

                    </button>

                </div>

                <!-- Bas de la carte -->
                <div class="px-6 py-4 bg-slate-50
                            dark:bg-gray-900/50
                            border-t border-slate-100
                            dark:border-gray-700 text-center">

                    <p class="text-xs font-medium
                              text-gray-400 dark:text-gray-500">

                        HTTP 503 &bull;

                        {{ $isFrench
                            ? 'Maintenance temporaire'
                            : 'Temporary maintenance' }}

                    </p>

                </div>

            </div>

        </div>

    </main>

    <!-- Pied de page -->
    <footer class="px-4 py-6 text-center">

        <p class="text-xs sm:text-sm text-gray-400
                  dark:text-gray-500">

            &copy; {{ date('Y') }} GESTPHAR &mdash;

            {{ $isFrench
                ? 'Kinshasa, RDC'
                : 'Kinshasa, DRC' }}.

        </p>

        <p class="mt-2 text-xs text-gray-400
                  dark:text-gray-500">

            {{ $isFrench
                ? 'Tous droits réservés.'
                : 'All rights reserved.' }}

        </p>

    </footer>

</body>

</html>