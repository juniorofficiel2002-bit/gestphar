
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

    <link rel="icon" type="image/png" href="{{ \App\Models\Setting::portalImage('site_favicon_url') }}">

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

    @auth('web')
    <style>
      body.gp-portal { background: linear-gradient(135deg,#ecfdf5,#f8fafc 60%); }
      .dark body.gp-portal { background: linear-gradient(135deg,#052e2b,#111827 65%); }
      .gp-portal main section { border-radius: 20px; box-shadow: 0 8px 28px rgba(4,120,87,.08); }
      .gp-portal main h1 { letter-spacing: -.035em; }
      .gp-portal main a:focus-visible { outline: 3px solid #10b981; outline-offset: 3px; }
      .gp-portal .gp-nav { display:flex; flex-wrap:wrap; gap:10px; max-width:1200px; margin:20px auto; padding:12px 20px; }
      .gp-nav a { background:#047857; color:white; padding:10px 16px; border-radius:12px; font-weight:600; }
    </style>
    @endauth
    @stack('styles')

    <x-gestphar-transition-assets />
    @if(auth('web')->user()?->reduce_animations)
        <style>
            *, *::before, *::after { animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; }
            #gestphar-transition { display: none !important; }
        </style>
    @endif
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

<body class="{{ auth('web')->check() ? 'gp-portal' : '' }} relative isolate text-gray-800 dark:text-gray-200
             font-sans antialiased flex flex-col min-h-screen
             bg-slate-50 dark:bg-gray-900 transition-colors duration-300">
    <x-gestphar-transition />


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

        $isAdmin = (bool) ($currentUser?->is_admin);

        $unreadSupport = $currentUser && !$isAdmin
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

        $navigationLinks = $isAdmin ? [
            [
                'route' => 'home',
                'label' => $isFrench ? 'Accueil' : 'Home',
                'active' => 'home',
                'icon' => 'M3 10l9-7 9 7v11h-6v-7H9v7H3z',
            ],
        ] : [

            [
                'route' => 'dashboard',
                'label' => $isFrench ? 'Mon espace' : 'My account',
                'active' => 'dashboard',
                'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
            ],

            [
                'route' => 'client.notifications',
                'label' => 'Notifications',
                'active' => 'client.notifications',
                'badge' => $currentUser && !$isAdmin ? collect(app(\App\Services\ClientNotificationFeed::class)->items($currentUser))->where('read', false)->count() : 0,
                'icon' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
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
                            src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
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

                                    @if(in_array($link['route'], ['client.notifications', 'support.index'], true) || ($link['badge'] ?? 0) > 0)

                                        <span data-gp-count="{{ $link['route'] }}" style="{{ ($link['badge'] ?? 0) > 0 ? '' : 'display:none' }}" class="inline-flex items-center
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

                                <a href="{{ $isAdmin ? url('/admin') : route('settings') }}"
                                   title="{{ $isAdmin ? ($isFrench ? 'Administration' : 'Admin panel') : __('messages.settings') }}"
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

                                                <svg aria-hidden="true" class="w-1/2 h-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>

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
                                      action="{{ route('logout') }}" data-gp-transition-form>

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

                            @unless($isAdmin)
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

                                @if(true)

                                    <span data-gp-count="support.index" style="{{ $unreadSupport > 0 ? '' : 'display:none' }}" class="absolute -top-1 -right-1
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

                            @endunless

                            <!-- Avatar mobile -->

                            <a href="{{ $isAdmin ? url('/admin') : route('settings') }}"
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

                                    <svg aria-hidden="true" class="w-1/2 h-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>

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

                                    <svg aria-hidden="true" class="w-1/2 h-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>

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

                                @if(in_array($link['route'], ['client.notifications', 'support.index'], true) || ($link['badge'] ?? 0) > 0)

                                    <span data-gp-count="{{ $link['route'] }}" style="{{ ($link['badge'] ?? 0) > 0 ? '' : 'display:none' }}" class="bg-red-500 text-white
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
                              action="{{ route('logout') }}" data-gp-transition-form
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

                        <div class="flex justify-center pt-4">
    <nav class="inline-flex items-center gap-1 bg-slate-100 dark:bg-gray-900 rounded-xl p-1"
         aria-label="{{ $isFrench ? 'Langue' : 'Language' }}">

        <a href="{{ route('locale.switch', 'fr') }}"
           lang="fr"
           aria-current="{{ $isFrench ? 'true' : 'false' }}"
           class="px-3 py-2 rounded-lg text-xs font-bold transition {{ $isFrench ? 'bg-white dark:bg-gray-700 text-primary shadow-sm' : 'text-gray-500 hover:text-primary' }}">
            FR
        </a>

        <a href="{{ route('locale.switch', 'en') }}"
           lang="en"
           aria-current="{{ !$isFrench ? 'true' : 'false' }}"
           class="px-3 py-2 rounded-lg text-xs font-bold transition {{ !$isFrench ? 'bg-white dark:bg-gray-700 text-primary shadow-sm' : 'text-gray-500 hover:text-primary' }}">
            EN
        </a>

    </nav>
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


        @unless(request()->routeIs('home'))
            @include('partials.gp-client-back')
        @endunless

        @yield('content')

    </main>

    <!-- ============================================
         PIED DE PAGE
    ============================================= -->

    @unless(request()->routeIs('support.index', 'support.show'))
        @include('components.gp-footer')
    @endunless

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

@include('components.gp-idle', ['gpGuard' => 'web'])
@if($currentUser && !$isAdmin)
<script>
(() => {
    let busy = false;
    const timer = setInterval(async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const r = await fetch(@json(route('gp.client.counts')), {headers:{Accept:'application/json'},cache:'no-store',redirect:'error'});
            if ([401,403,419].includes(r.status)) { clearInterval(timer); return; }
            if (!r.ok) return;
            const counts = await r.json();
            document.querySelectorAll('[data-gp-count]').forEach(el => {
                const n = counts[el.dataset.gpCount];
                if (!Number.isInteger(n) || n < 0) return;
                el.textContent = n > 99 ? '99+' : String(n);
                el.style.display = n ? '' : 'none';
            });
        } catch (e) {} finally { busy = false; }
    }, 15000);
    window.addEventListener('pagehide', () => clearInterval(timer), {once:true});
})();
</script>
@endif
@include('components.gp-cookie-consent')

</body>

</html>