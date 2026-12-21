<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="scroll-smooth">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#10b981">

    <title>
        {{ config('app.name', 'GESTPHAR') }} - @yield('title', __('messages.title'))
    </title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Initialisation du thème -->

    <script>
        if (@json(auth()->check() ? auth()->user()->theme : 'light') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <!-- Tailwind CSS -->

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

    <!-- Police Inter -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet"
    >

    <style>

        ::selection {
            background: #10b981;
            color: #ffffff;
        }

        html {
            scroll-padding-top: 100px;
        }

        body {
            -webkit-tap-highlight-color: transparent;
        }

        #mobile-menu:not(.hidden) {
            animation: menuAppear 0.2s ease-out;
        }

        @keyframes menuAppear {

            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }

        }

        @media (prefers-reduced-motion: reduce) {

            html {
                scroll-behavior: auto !important;
            }

            #mobile-menu {
                animation: none !important;
            }

        }

    </style>

    @stack('styles')

</head>

<body class="relative isolate text-gray-800 dark:text-gray-200
             font-sans antialiased flex flex-col min-h-screen
             bg-slate-50 dark:bg-gray-900 transition-colors duration-300">

    @php

        $currentUser = auth()->user();

        $isFrench = app()->getLocale() !== 'en';

        $avatarUrl = null;

        if ($currentUser?->profile_photo_path) {

            try {

                if (filled(config('filesystems.disks.public.url'))) {

                    $avatarUrl = \Illuminate\Support\Facades\Storage::disk('public')
                        ->url($currentUser->profile_photo_path);

                }

            } catch (\Throwable $e) {

                $avatarUrl = null;

            }

        }

        $recoveryLabel = $isFrench
            ? 'Récupérer mes achats'
            : 'Recover my purchases';

        // ============================================
        // MESSAGES NON LUS
        // ============================================

        $unreadSupport = $currentUser
            ? \App\Models\SupportMessage::where('sender_type', 'admin')
                ->whereNull('read_at')
                ->whereHas(
                    'conversation',
                    fn ($query) => $query->where(
                        'user_id',
                        $currentUser->id
                    )
                )
                ->count()
            : 0;

        // ============================================
        // NAVIGATION CLIENT CONNECTÉ
        // ============================================

        $navigationLinks = [

            [
                'route' => 'dashboard',
                'label' => __('messages.dashboard'),
                'active' => 'dashboard',
                'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
            ],

            [
                'route' => 'support.index',
                'label' => $isFrench ? 'Messagerie' : 'Messages',
                'active' => 'support.*',
                'icon' => 'M4 4h16v12H9l-5 4V4Z',
                'badge' => $unreadSupport,
            ],

            [
                'route' => 'reset.index',
                'label' => __('messages.reset'),
                'active' => 'reset.*',
                'icon' => 'M20 11a8 8 0 1 0-2 6M20 4v7h-7',
            ],

            [
                'route' => 'recovery.index',
                'label' => $recoveryLabel,
                'active' => 'recovery.*',
                'icon' => 'M3 5h18v14H3zM3 7l9 6 9-6',
            ],

            [
                'route' => 'settings',
                'label' => __('messages.settings'),
                'active' => 'settings*',
                'icon' => 'M4 7h16M4 17h16M8 4v6M16 14v6',
            ],

        ];

        // ============================================
        // NAVIGATION VISITEUR
        // ============================================

        $guestNavigationLinks = [

            [
                'route' => 'reset.index',
                'label' => __('messages.reset'),
                'active' => 'reset.*',
                'icon' => 'M20 11a8 8 0 1 0-2 6M20 4v7h-7',
            ],

            [
                'route' => 'recovery.index',
                'label' => $recoveryLabel,
                'active' => 'recovery.*',
                'icon' => 'M3 5h18v14H3zM3 7l9 6 9-6',
            ],

            [
                'route' => 'login',
                'label' => __('messages.login'),
                'active' => 'login',
                'icon' => 'M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4',
            ],

        ];

    @endphp

    <!-- ============================================
         ARRIÈRE-PLAN GÉNÉRAL
    ============================================= -->

    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none"
         aria-hidden="true">

        <div class="absolute inset-0 bg-cover bg-center
                    blur-[3px] scale-105 dark:opacity-10"
             style="background-image: url('{{ asset('images/background.jpg') }}');">
        </div>

        <div class="absolute inset-0 bg-slate-50/95
                    dark:bg-gray-900/95 transition-colors duration-300">
        </div>

        <div class="absolute -top-32 -right-32 w-96 h-96
                    bg-primary/5 rounded-full blur-3xl">
        </div>

        <div class="absolute bottom-0 -left-32 w-96 h-96
                    bg-primary/5 rounded-full blur-3xl">
        </div>

    </div>

    <!-- ============================================
         NAVIGATION PRINCIPALE
    ============================================= -->

    <header class="sticky top-0 z-50">

        <nav class="bg-white/90 dark:bg-gray-800/90
                    backdrop-blur-xl border-b border-slate-200/80
                    dark:border-gray-700 shadow-sm
                    transition-colors duration-300"
             aria-label="{{ __('messages.title') }}">

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="flex items-center justify-between
                            gap-4 h-16 sm:h-20">

                    <!-- Logo GESTPHAR -->

                    <a href="{{ route('home') }}"
                       class="flex items-center gap-3 shrink-0 group">

                        <img
                            src="{{ asset('images/logo.png') }}"
                            alt="GESTPHAR"
                            class="h-9 sm:h-11 w-auto
                                   group-hover:scale-105 transition-transform"
                        >

                        <div>

                            <span class="block text-lg sm:text-2xl
                                         font-extrabold tracking-tight
                                         text-dark dark:text-white">

                                GEST<span class="text-primary">PHAR</span>

                            </span>

                        </div>

                    </a>

                    <!-- ============================================
                         NAVIGATION ORDINATEUR
                    ============================================= -->

                    <div class="hidden xl:flex items-center gap-2">

                        @auth

                            @foreach($navigationLinks as $link)

                                <a href="{{ route($link['route']) }}"

                                   @if(request()->routeIs($link['active']))
                                       aria-current="page"
                                   @endif

                                   class="relative inline-flex items-center gap-2
                                          px-3 py-2.5 rounded-xl
                                          text-sm font-semibold transition
                                          {{ request()->routeIs($link['active'])
                                              ? 'bg-primary/10 text-primary'
                                              : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-gray-700 hover:text-primary' }}">

                                    <svg class="w-4 h-4 shrink-0"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.7"
                                         aria-hidden="true">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="{{ $link['icon'] }}"/>

                                    </svg>

                                    {{ $link['label'] }}

                                    @if(($link['badge'] ?? 0) > 0)

                                        <span class="inline-flex items-center
                                                     justify-center min-w-[20px]
                                                     h-5 px-1.5 rounded-full
                                                     bg-red-500 text-white
                                                     text-[10px] font-bold">

                                            {{ $link['badge'] > 99
                                                ? '99+'
                                                : $link['badge'] }}

                                        </span>

                                    @endif

                                </a>

                            @endforeach

                            <!-- Compte utilisateur -->

                            <div class="flex items-center gap-3
                                        ml-2 pl-4 border-l
                                        border-slate-200 dark:border-gray-700">

                                <a href="{{ route('settings') }}"
                                   title="{{ __('messages.settings') }}"
                                   class="flex items-center gap-3 group">

                                    <div class="w-10 h-10 rounded-xl
                                                overflow-hidden shrink-0
                                                bg-primary/10 text-primary
                                                ring-2 ring-primary/10
                                                flex items-center justify-center">

                                        @if($avatarUrl)

                                            <img src="{{ $avatarUrl }}"
                                                 alt="{{ $currentUser->name }}"
                                                 class="w-full h-full object-cover"
                                                 referrerpolicy="no-referrer">

                                        @else

                                            <span class="font-bold text-sm">

                                                {{ $currentUser->initials() }}

                                            </span>

                                        @endif

                                    </div>

                                    <div class="hidden 2xl:block">

                                        <p class="text-sm font-bold
                                                  text-gray-900 dark:text-white
                                                  max-w-[120px] truncate">

                                            {{ $currentUser->name }}

                                        </p>

                                        <p class="text-xs text-gray-500">

                                            {{ $currentUser->is_admin
                                                ? ($isFrench
                                                    ? 'Administrateur'
                                                    : 'Administrator')
                                                : ($isFrench
                                                    ? 'Client'
                                                    : 'Customer') }}

                                        </p>

                                    </div>

                                </a>

                                @if($currentUser->is_admin)

                                    <a href="{{ url('/admin') }}"
                                       class="inline-flex items-center
                                              justify-center w-10 h-10
                                              rounded-xl bg-amber-100
                                              dark:bg-amber-900/30
                                              text-amber-700 dark:text-amber-400
                                              hover:bg-amber-200 transition"
                                       title="{{ $isFrench
                                           ? 'Administration'
                                           : 'Administration' }}">

                                        <svg class="w-5 h-5"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="1.7">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  d="m9 12 2 2 4-4"/>

                                        </svg>

                                    </a>

                                @endif

                                <!-- Déconnexion -->

                                <form method="POST"
                                      action="{{ route('logout') }}">

                                    @csrf

                                    <button type="submit"
                                            title="{{ __('messages.logout') }}"
                                            aria-label="{{ __('messages.logout') }}"
                                            class="inline-flex items-center
                                                   justify-center w-10 h-10
                                                   rounded-xl text-red-500
                                                   hover:bg-red-50
                                                   dark:hover:bg-red-900/20
                                                   transition">

                                        <svg class="w-5 h-5"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="1.8">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>

                                        </svg>

                                    </button>

                                </form>

                            </div>

                        @else

                            @foreach($guestNavigationLinks as $link)

                                <a href="{{ route($link['route']) }}"
                                   class="inline-flex items-center gap-2
                                          px-3 py-2.5 rounded-xl
                                          text-sm font-semibold transition
                                          {{ request()->routeIs($link['active'])
                                              ? 'bg-primary/10 text-primary'
                                              : 'text-gray-600 dark:text-gray-300 hover:text-primary' }}">

                                    <svg class="w-4 h-4"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.7">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="{{ $link['icon'] }}"/>

                                    </svg>

                                    {{ $link['label'] }}

                                </a>

                            @endforeach

                            <!-- Inscription -->

                            <a href="{{ route('register') }}"
                               class="px-5 py-3 rounded-xl
                                      bg-primary hover:bg-secondary
                                      text-white font-bold text-sm
                                      shadow-lg shadow-primary/20
                                      transition">

                                {{ __('messages.register') }}

                            </a>

                            <!-- Langues -->

                            <div class="inline-flex items-center gap-1
                                        bg-slate-100 dark:bg-gray-900
                                        rounded-xl p-1 ml-2">

                                <a href="{{ route('locale.switch', 'fr') }}"
                                   lang="fr"
                                   class="px-3 py-2 rounded-lg
                                          text-xs font-bold transition
                                          {{ $isFrench
                                              ? 'bg-white dark:bg-gray-700 text-primary shadow-sm'
                                              : 'text-gray-500 hover:text-primary' }}">

                                    FR

                                </a>

                                <a href="{{ route('locale.switch', 'en') }}"
                                   lang="en"
                                   class="px-3 py-2 rounded-lg
                                          text-xs font-bold transition
                                          {{ !$isFrench
                                              ? 'bg-white dark:bg-gray-700 text-primary shadow-sm'
                                              : 'text-gray-500 hover:text-primary' }}">

                                    EN

                                </a>

                            </div>

                        @endauth

                    </div>

                    <!-- ============================================
                         COMMANDES MOBILE
                    ============================================= -->

                    <div class="flex xl:hidden items-center gap-3">

                        @auth

                            <!-- Accès rapide à la messagerie -->

                            <a href="{{ route('support.index') }}"
                               aria-label="{{ $isFrench
                                   ? 'Messagerie'
                                   : 'Messages' }}"
                               class="relative flex items-center
                                      justify-center w-10 h-10
                                      rounded-xl bg-primary/10
                                      text-primary">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.8">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M4 4h16v12H9l-5 4V4Z"/>

                                </svg>

                                @if($unreadSupport > 0)

                                    <span class="absolute -top-1 -right-1
                                                 min-w-[18px] h-[18px]
                                                 flex items-center justify-center
                                                 rounded-full bg-red-500
                                                 text-white text-[10px]
                                                 font-bold px-1">

                                        {{ $unreadSupport > 99
                                            ? '99+'
                                            : $unreadSupport }}

                                    </span>

                                @endif

                            </a>

                            <!-- Avatar mobile -->

                            <a href="{{ route('settings') }}"
                               class="w-10 h-10 rounded-xl
                                      bg-primary/10 text-primary
                                      overflow-hidden flex items-center
                                      justify-center font-bold text-sm">

                                @if($avatarUrl)

                                    <img src="{{ $avatarUrl }}"
                                         alt="{{ $currentUser->name }}"
                                         class="w-full h-full object-cover"
                                         referrerpolicy="no-referrer">

                                @else

                                    {{ $currentUser->initials() }}

                                @endif

                            </a>

                        @endauth

                        <!-- Bouton menu -->

                        <button id="mobile-menu-btn"
                                type="button"
                                aria-controls="mobile-menu"
                                aria-expanded="false"
                                aria-label="{{ $isFrench
                                    ? 'Menu de navigation'
                                    : 'Navigation menu' }}"
                                class="w-10 h-10 rounded-xl
                                       flex items-center justify-center
                                       bg-slate-100 dark:bg-gray-700
                                       text-gray-700 dark:text-white
                                       hover:text-primary transition">

                            <svg id="menu-open-icon"
                                 class="w-6 h-6"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="2">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M4 6h16M4 12h16M4 18h16"/>

                            </svg>

                            <svg id="menu-close-icon"
                                 class="hidden w-6 h-6"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="2">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M6 6l12 12M18 6 6 18"/>

                            </svg>

                        </button>

                    </div>

                </div>

            </div>

            <!-- ============================================
                 MENU MOBILE
            ============================================= -->

            <div id="mobile-menu"
                 class="hidden xl:hidden border-t
                        border-gray-100 dark:border-gray-700
                        bg-white dark:bg-gray-800
                        max-h-[80vh] overflow-y-auto">

                <div class="max-w-7xl mx-auto
                            px-4 sm:px-6 py-5 space-y-2">

                    @auth

                        <!-- Informations utilisateur -->

                        <div class="flex items-center gap-4
                                    p-4 rounded-2xl
                                    bg-slate-50 dark:bg-gray-900
                                    mb-4">

                            <div class="w-14 h-14 rounded-2xl
                                        bg-primary/10 text-primary
                                        overflow-hidden shrink-0
                                        flex items-center justify-center
                                        font-extrabold text-lg">

                                @if($avatarUrl)

                                    <img src="{{ $avatarUrl }}"
                                         alt="{{ $currentUser->name }}"
                                         class="w-full h-full object-cover"
                                         referrerpolicy="no-referrer">

                                @else

                                    {{ $currentUser->initials() }}

                                @endif

                            </div>

                            <div class="min-w-0">

                                <p class="font-bold text-gray-900
                                          dark:text-white truncate">

                                    {{ $currentUser->name }}

                                </p>

                                <p class="text-sm text-gray-500
                                          dark:text-gray-400 truncate">

                                    {{ $currentUser->email }}

                                </p>

                                <span class="text-xs font-semibold
                                             text-primary">

                                    {{ $currentUser->is_admin
                                        ? ($isFrench
                                            ? 'Administrateur'
                                            : 'Administrator')
                                        : ($isFrench
                                            ? 'Espace client'
                                            : 'Customer account') }}

                                </span>

                            </div>

                        </div>

                        <!-- Liens de navigation -->

                        @foreach($navigationLinks as $link)

                            <a href="{{ route($link['route']) }}"

                               @if(request()->routeIs($link['active']))
                                   aria-current="page"
                               @endif

                               class="flex items-center gap-3
                                      px-4 py-3.5 rounded-xl
                                      text-sm font-semibold transition
                                      {{ request()->routeIs($link['active'])
                                          ? 'bg-primary/10 text-primary'
                                          : 'text-gray-700 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-gray-700' }}">

                                <svg class="w-5 h-5 shrink-0"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="{{ $link['icon'] }}"/>

                                </svg>

                                <span class="flex-1">

                                    {{ $link['label'] }}

                                </span>

                                @if(($link['badge'] ?? 0) > 0)

                                    <span class="bg-red-500 text-white
                                                 px-2.5 py-1 rounded-full
                                                 text-xs font-bold">

                                        {{ $link['badge'] > 99
                                            ? '99+'
                                            : $link['badge'] }}

                                    </span>

                                @endif

                            </a>

                        @endforeach

                        <!-- Administration -->

                        @if($currentUser->is_admin)

                            <a href="{{ url('/admin') }}"
                               class="flex items-center gap-3
                                      px-4 py-3.5 rounded-xl
                                      bg-amber-50 dark:bg-amber-900/20
                                      text-amber-700 dark:text-amber-400
                                      font-bold text-sm">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="m9 12 2 2 4-4"/>

                                </svg>

                                {{ $isFrench
                                    ? 'Panneau administratif'
                                    : 'Admin panel' }}

                            </a>

                        @endif

                        <!-- Déconnexion mobile -->

                        <form method="POST"
                              action="{{ route('logout') }}"
                              class="pt-3 mt-3 border-t
                                     border-gray-100 dark:border-gray-700">

                            @csrf

                            <button type="submit"
                                    class="flex items-center gap-3
                                           w-full px-4 py-3.5 rounded-xl
                                           text-red-600 dark:text-red-400
                                           hover:bg-red-50
                                           dark:hover:bg-red-900/20
                                           font-semibold text-sm transition">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.8">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>

                                </svg>

                                {{ __('messages.logout') }}

                            </button>

                        </form>

                    @else

                        @foreach($guestNavigationLinks as $link)

                            <a href="{{ route($link['route']) }}"

                               @if(request()->routeIs($link['active']))
                                   aria-current="page"
                               @endif

                               class="flex items-center gap-3
                                      px-4 py-3.5 rounded-xl
                                      text-sm font-semibold transition
                                      {{ request()->routeIs($link['active'])
                                          ? 'bg-primary/10 text-primary'
                                          : 'text-gray-700 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-gray-700' }}">

                                <svg class="w-5 h-5 shrink-0"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="{{ $link['icon'] }}"/>

                                </svg>

                                {{ $link['label'] }}

                            </a>

                        @endforeach

                        <!-- Inscription mobile -->

                        <a href="{{ route('register') }}"
                           class="block px-4 py-3.5 rounded-xl
                                  bg-primary text-white font-bold
                                  text-sm text-center hover:bg-secondary
                                  shadow-lg shadow-primary/20 transition">

                            {{ __('messages.register') }}

                        </a>

                        <!-- Langues mobile -->

                        <div class="flex items-center justify-center
                                    gap-2 pt-4">

                            <a href="{{ route('locale.switch', 'fr') }}"
                               lang="fr"
                               class="px-5 py-2 rounded-lg text-sm font-bold
                                      {{ $isFrench
                                          ? 'bg-primary/10 text-primary'
                                          : 'bg-gray-100 dark:bg-gray-700 text-gray-500' }}">

                                Français

                            </a>

                            <a href="{{ route('locale.switch', 'en') }}"
                               lang="en"
                               class="px-5 py-2 rounded-lg text-sm font-bold
                                      {{ !$isFrench
                                          ? 'bg-primary/10 text-primary'
                                          : 'bg-gray-100 dark:bg-gray-700 text-gray-500' }}">

                                English

                            </a>

                        </div>

                    @endauth

                </div>

            </div>

        </nav>

    </header>

    <!-- ============================================
         CONTENU PRINCIPAL
    ============================================= -->

    <main class="flex-grow min-w-0">

        @yield('content')

    </main>

    <!-- ============================================
         PIED DE PAGE
    ============================================= -->

    <footer class="mt-auto bg-white/90 dark:bg-gray-800/90
                   backdrop-blur-xl border-t border-slate-200
                   dark:border-gray-700 transition-colors duration-300">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8
                    py-8 sm:py-10">

            <div class="flex flex-col lg:flex-row
                        items-center lg:items-start
                        justify-between gap-8">

                <!-- Identité GESTPHAR -->

                <div class="text-center lg:text-left">

                    <a href="{{ route('home') }}"
                       class="inline-flex items-center gap-3 mb-3">

                        <img
                            src="{{ asset('images/logo.png') }}"
                            alt="GESTPHAR"
                            class="h-9 w-auto"
                        >

                        <span class="text-xl font-extrabold
                                     text-dark dark:text-white">

                            GEST<span class="text-primary">PHAR</span>

                        </span>

                    </a>

                    <!-- Localisation -->

                    <div class="flex items-center justify-center
                                lg:justify-start gap-2 text-sm
                                text-gray-500 dark:text-gray-400">

                        <svg class="w-4 h-4 text-primary"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M20 10c0 5-8 11-8 11S4 15 4 10
                                     a8 8 0 1 1 16 0Z"/>

                            <circle cx="12" cy="10" r="2.5"/>

                        </svg>

                        {{ $isFrench
                            ? 'Kinshasa, RDC'
                            : 'Kinshasa, DRC' }}

                    </div>

                </div>

                <!-- Liens utiles -->

                <div class="flex flex-wrap items-center
                            justify-center gap-4 sm:gap-6
                            text-sm font-medium
                            text-gray-500 dark:text-gray-400">

                    <!-- Réinitialisation -->

                    <a href="{{ route('reset.index') }}"
                       class="hover:text-primary transition">

                        {{ __('messages.reset_license') }}

                    </a>

                    <!-- Récupération des achats -->

                    <a href="{{ route('recovery.index') }}"
                       class="hover:text-primary transition
                              {{ request()->routeIs('recovery.*')
                                  ? 'text-primary font-semibold'
                                  : '' }}">

                        {{ $recoveryLabel }}

                    </a>

                    <!-- Messagerie -->

                    @auth

                        <a href="{{ route('support.index') }}"
                           class="inline-flex items-center gap-2
                                  hover:text-primary transition
                                  {{ request()->routeIs('support.*')
                                      ? 'text-primary font-semibold'
                                      : '' }}">

                            {{ $isFrench
                                ? 'Assistance'
                                : 'Support' }}

                            @if($unreadSupport > 0)

                                <span class="bg-red-500 text-white
                                             rounded-full px-2 py-0.5
                                             text-[10px] font-bold">

                                    {{ $unreadSupport > 99
                                        ? '99+'
                                        : $unreadSupport }}

                                </span>

                            @endif

                        </a>

                    @endauth

                    <!-- Mentions légales -->

                    <a href="#"
                       class="hover:text-primary transition">

                        {{ __('messages.legal') }}

                    </a>

                </div>

                <!-- Sélection de la langue -->

                @guest

                    <div class="inline-flex items-center gap-1
                                bg-slate-100 dark:bg-gray-900
                                rounded-xl p-1">

                        <a href="{{ route('locale.switch', 'fr') }}"
                           lang="fr"
                           aria-label="Français"
                           class="px-4 py-2 rounded-lg
                                  text-xs font-bold transition
                                  {{ app()->getLocale() === 'fr'
                                      ? 'bg-white dark:bg-gray-700 text-primary shadow-sm'
                                      : 'text-gray-500 dark:text-gray-400 hover:text-primary' }}">

                            FR

                        </a>

                        <a href="{{ route('locale.switch', 'en') }}"
                           lang="en"
                           aria-label="English"
                           class="px-4 py-2 rounded-lg
                                  text-xs font-bold transition
                                  {{ app()->getLocale() === 'en'
                                      ? 'bg-white dark:bg-gray-700 text-primary shadow-sm'
                                      : 'text-gray-500 dark:text-gray-400 hover:text-primary' }}">

                            EN

                        </a>

                    </div>

                @endguest

            </div>

            <!-- Copyright -->

            <div class="mt-8 pt-6 border-t
                        border-slate-100 dark:border-gray-700
                        flex flex-col sm:flex-row items-center
                        justify-between gap-4">

                <p class="text-xs sm:text-sm text-gray-500
                          dark:text-gray-400">

                    &copy; {{ date('Y') }} GESTPHAR.

                    {{ $isFrench
                        ? 'Tous droits réservés.'
                        : 'All rights reserved.' }}

                </p>

                <!-- Retour en haut -->

                <a href="#"
                   class="inline-flex items-center gap-2
                          text-xs font-semibold text-gray-400
                          hover:text-primary transition"
                   aria-label="{{ $isFrench
                       ? 'Retour en haut'
                       : 'Back to top' }}">

                    {{ $isFrench
                        ? 'Retour en haut'
                        : 'Back to top' }}

                    <svg class="w-4 h-4"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M12 19V5m-6 6 6-6 6 6"/>

                    </svg>

                </a>

            </div>

        </div>

    </footer>

    <!-- ============================================
         GESTION DU MENU MOBILE
    ============================================= -->

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const button = document.getElementById('mobile-menu-btn');

            const menu = document.getElementById('mobile-menu');

            const openIcon = document.getElementById('menu-open-icon');

            const closeIcon = document.getElementById('menu-close-icon');

            if (!button || !menu || !openIcon || !closeIcon) {

                return;

            }

            function setMenu(open) {

                menu.classList.toggle('hidden', !open);

                openIcon.classList.toggle('hidden', open);

                closeIcon.classList.toggle('hidden', !open);

                button.setAttribute(
                    'aria-expanded',
                    String(open)
                );

            }

            // Ouvrir ou fermer le menu.

            button.addEventListener('click', function () {

                const isOpen =
                    button.getAttribute('aria-expanded') === 'true';

                setMenu(!isOpen);

            });

            // Fermer après sélection d'un lien.

            menu.querySelectorAll('a').forEach(function (link) {

                link.addEventListener('click', function () {

                    setMenu(false);

                });

            });

            // Fermer lors d'un clic extérieur.

            document.addEventListener('click', function (event) {

                if (
                    !menu.contains(event.target) &&
                    !button.contains(event.target)
                ) {

                    setMenu(false);

                }

            });

            // Fermer avec la touche Échap.

            document.addEventListener('keydown', function (event) {

                if (
                    event.key === 'Escape' &&
                    button.getAttribute('aria-expanded') === 'true'
                ) {

                    setMenu(false);

                    button.focus();

                }

            });

            // Réinitialiser lors du passage sur ordinateur.

            window.addEventListener('resize', function () {

                if (window.innerWidth >= 1280) {

                    setMenu(false);

                }

            });

        });

    </script>

    @stack('scripts')

</body>

</html>