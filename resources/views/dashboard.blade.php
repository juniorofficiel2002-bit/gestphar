@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')

@php
    $user = auth()->user();
    $isFrench = app()->getLocale() !== 'en';

    $tr = fn ($fr, $en) => $isFrench ? $fr : $en;

    $totalOrders = $orders->count();
    $paidOrders = $orders->where('status', 'paid')->count();
    $pendingOrders = $orders->where('status', 'pending')->count();
    $failedOrders = $orders->where('status', 'failed')->count();
    $blockedOrders = $orders->where('status', 'blocked')->count();

    $availableLicenses = $orders->filter(
        fn ($order) => $order->isPaid() && $order->license && $order->license->isActive() && !$order->license->isMachineBlocked()
    )->count();

    $blockedLicenses = $orders->filter(
        fn ($order) => $order->license && ($order->status === 'blocked'
            || ($order->isPaid() && $order->license->isMachineBlocked()))
    )->count();

    // ============================================
    // PHOTO DE PROFIL
    // ============================================

    $avatarUrl = null;

    if (
        filled($user->profile_photo_path)
        && filled(config('filesystems.disks.public.url'))
    ) {
        try {
            $avatarUrl = \Illuminate\Support\Facades\Storage::disk('public')
                ->url($user->profile_photo_path);
        } catch (\Throwable $e) {
            $avatarUrl = null;
        }
    }

    // ============================================
    // MESSAGERIE
    // ============================================

    $unreadSupport = \App\Models\SupportMessage::where(
        'sender_type',
        'admin'
    )
        ->whereNull('read_at')
        ->whereHas(
            'conversation',
            fn ($query) => $query->where('user_id', $user->id)
        )
        ->count();

    // ============================================
    // PROGRAMME DE FIDÉLITÉ
    // ============================================

    $loyaltyEnabled = $loyaltyEnabled ?? false;
    $loyaltyAccount = $loyaltyAccount ?? null;
    $loyaltyPoints = (int) ($loyaltyPoints ?? 0);
    $lifetimePoints = (int) ($lifetimePoints ?? 0);
    $loyaltyLevel = $loyaltyLevel ?? 'bronze';
    $loyaltyTransactions = $loyaltyTransactions ?? collect();

    $levelLabel = match ($loyaltyLevel) {
        'platinum' => $tr('Platine', 'Platinum'),
        'gold' => $tr('Or', 'Gold'),
        'silver' => $tr('Argent', 'Silver'),
        default => 'Bronze',
    };

    $levelColor = match ($loyaltyLevel) {
        'platinum' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
        'gold' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        'silver' => 'bg-slate-200 text-slate-700 dark:bg-gray-700 dark:text-gray-300',
        default => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
    };

    $nextLevel = match ($loyaltyLevel) {
        'bronze' => 500,
        'silver' => 1000,
        'gold' => 2000,
        default => null,
    };

    $nextLevelLabel = match ($loyaltyLevel) {
        'bronze' => $tr('Argent', 'Silver'),
        'silver' => $tr('Or', 'Gold'),
        'gold' => $tr('Platine', 'Platinum'),
        default => $tr('Niveau maximum', 'Highest level'),
    };

    $progress = $nextLevel
        ? min(100, max(0, ($lifetimePoints / $nextLevel) * 100))
        : 100;

    // ============================================
    // STATISTIQUES CLIENT
    // ============================================

    $statistics = [
        [
            'label' => $tr('Mes commandes', 'My orders'),
            'value' => $totalOrders,
            'color' => 'text-primary',
            'background' => 'bg-primary/10',
            'icon' => 'M4 5h16v16H4zM9 5V3h6v2M8 11h8M8 15h8',
        ],
        [
            'label' => $tr('Commandes payées', 'Paid orders'),
            'value' => $paidOrders,
            'color' => 'text-emerald-600 dark:text-emerald-400',
            'background' => 'bg-emerald-100 dark:bg-emerald-900/30',
            'icon' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM8 12l3 3 5-6',
        ],
        [
            'label' => $tr('En attente', 'Pending'),
            'value' => $pendingOrders,
            'color' => 'text-amber-600 dark:text-amber-400',
            'background' => 'bg-amber-100 dark:bg-amber-900/30',
            'icon' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM12 6v6l4 2',
        ],
        [
            'label' => $tr('Licences disponibles', 'Available licenses'),
            'value' => $availableLicenses,
            'color' => 'text-blue-600 dark:text-blue-400',
            'background' => 'bg-blue-100 dark:bg-blue-900/30',
            'icon' => 'M15 3a6 6 0 1 1-4 10L4 20H2v-4l7-7a6 6 0 0 1 6-6Z',
        ],
        [
            'label' => $tr('Licences ou stations bloquées', 'Blocked licenses or workstations'),
            'value' => $blockedLicenses,
            'color' => 'text-red-600 dark:text-red-400',
            'background' => 'bg-red-100 dark:bg-red-900/30',
            'icon' => 'M12 8v4m0 4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
        ],
    ];

    // ============================================
    // ACCÈS RAPIDES
    // ============================================

    $quickActions = [
        [
            'route' => route('support.index'),
            'title' => $tr('Messagerie', 'Support messages'),
            'description' => $tr(
                'Contactez notre équipe et consultez vos conversations.',
                'Contact our team and view your conversations.'
            ),
            'icon' => 'M4 4h16v12H9l-5 4V4Z',
            'badge' => $unreadSupport,
        ],
        [
            'route' => route('recovery.index'),
            'title' => $tr('Récupérer mes achats', 'Recover my purchases'),
            'description' => $tr(
                'Retrouvez vos anciennes commandes grâce à votre adresse e-mail.',
                'Recover your previous orders using your email address.'
            ),
            'icon' => 'M3 5h18v14H3zM3 7l9 6 9-6',
        ],
        [
            'route' => route('reset.index'),
            'title' => $tr('Changer de station', 'Change workstation'),
            'description' => $tr(
                'Réinitialisez votre licence sans effectuer un nouvel achat.',
                'Reset your license without purchasing again.'
            ),
            'icon' => 'M20 11a8 8 0 1 0-2 6M20 4v7h-7',
        ],
        [
            'route' => route('product.show'),
            'title' => $tr('Découvrir GESTPHAR', 'Discover GESTPHAR'),
            'description' => $tr(
                'Découvrez les fonctionnalités du logiciel.',
                'Explore the software features.'
            ),
            'icon' => 'M3 3h18v14H3zM8 21h8M12 17v4',
        ],
        [
            'route' => route('settings'),
            'title' => __('messages.settings'),
            'description' => $tr(
                'Gérez votre profil, votre sécurité et vos préférences.',
                'Manage your profile, security and preferences.'
            ),
            'icon' => 'M4 7h16M4 17h16M8 4v6M16 14v6',
        ],
    ];

    if ($loyaltyEnabled && !$user->is_admin) {
        $quickActions[] = [
            'route' => '#loyalty',
            'title' => $tr('Ma fidélité', 'My loyalty'),
            'description' => $tr(
                'Consultez vos points et votre niveau de fidélité.',
                'View your points and loyalty level.'
            ),
            'icon' => 'M3 8h18v4H3zM5 12h14v9H5zM12 8v13M12 8C3 8 5 0 9 4l3 4M12 8c9 0 7-8 3-4l-3 4',
        ];
    }

    $supportEmail = \App\Models\Setting::get(
        'support_email',
        'support@gestphar.com'
    );

    $supportPhone = \App\Models\Setting::get(
        'support_phone',
        ''
    );

    // ============================================
    // CLASSES COMMUNES
    // ============================================

    $cardClass = 'bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-3xl shadow-sm';

    $primaryButton = 'inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-primary text-white text-sm font-bold hover:bg-secondary transition';

    $secondaryButton = 'inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-sm font-semibold hover:text-primary transition';

    $outlineButton = 'inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl border border-primary/30 text-primary text-sm font-semibold hover:bg-primary/10 transition';

    $mutedClass = 'text-sm text-gray-500 dark:text-gray-400';

    $formatAmount = fn ($amount, $currency) => number_format(
        (float) $amount,
        $currency === 'USD' ? 2 : 0,
        $isFrench ? ',' : '.',
        $isFrench ? ' ' : ','
    );
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8
            py-8 sm:py-12 lg:py-16 gp-wide-shell">

    {{-- ============================================
         EN-TÊTE UTILISATEUR
    ============================================= --}}

    <section class="{{ $cardClass }} relative overflow-hidden mb-8">

        <div class="absolute top-0 right-0 w-72 h-72
                    bg-primary/10 rounded-full blur-3xl
                    pointer-events-none">
        </div>

        <div class="relative p-6 sm:p-8 lg:p-10
                    flex flex-col sm:flex-row
                    sm:items-center justify-between gap-6 gp-flex-safe">

            <div class="flex items-center gap-4 sm:gap-6 gp-flex-safe">

                <div class="w-16 h-16 sm:w-24 sm:h-24
                            shrink-0 bg-primary text-white
                            rounded-3xl overflow-hidden
                            flex items-center justify-center
                            text-3xl font-bold ring-4 ring-primary/10 gp-flex-safe">

                    @if($avatarUrl)

                        <img src="{{ $avatarUrl }}"
                                     onerror="this.onerror=null;this.src='{{ asset('images/gp-person.svg') }}';this.classList.add('gp-default-avatar');"
                             alt="{{ __('messages.profile_photo') }}"
                             class="w-full h-full object-cover"
                             referrerpolicy="no-referrer">

                    @else
                        <img src="{{ asset('images/gp-person.svg') }}"
                             alt=""
                             class="gp-default-avatar"
                             aria-hidden="true">
@endif

                </div>

                <div class="min-w-0">

                    <p class="text-xs font-bold uppercase
                              tracking-widest text-primary mb-2">

                        {{ $tr(
                            'Votre espace personnel',
                            'Your personal space'
                        ) }}

                    </p>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl
                               font-extrabold text-dark
                               dark:text-white break-words">

                        {{ __('messages.hello') }},
                        {{ $user->name }}

                    </h1>

                    <p class="{{ $mutedClass }} mt-2 break-all">
                        {{ $user->email }}
                    </p>

                    <p class="{{ $mutedClass }} mt-3">

                        {{ $tr(
                            'Gérez vos achats, licences, téléchargements et demandes d’assistance.',
                            'Manage your purchases, licenses, downloads and support requests.'
                        ) }}

                    </p>

                </div>

            </div>

            <a href="{{ route('settings') }}"
               class="{{ $secondaryButton }}">

                <svg class="w-5 h-5"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="1.7"
                     aria-hidden="true">

                    <circle cx="12" cy="8" r="4"/>

                    <path stroke-linecap="round"
                          d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                </svg>

                {{ __('messages.settings') }}

            </a>

        </div>

    </section>

    {{-- ============================================
         NOTIFICATIONS
    ============================================= --}}

    @if(session('success'))

        <div role="status"
             class="mb-6 p-4 rounded-xl
                    bg-green-100 text-green-800
                    dark:bg-green-900/30 dark:text-green-300">

            {{ session('success') }}

        </div>

    @endif

    @if(session('info'))

        <div role="status"
             class="mb-6 p-4 rounded-xl
                    bg-blue-50 text-blue-700
                    dark:bg-blue-900/30 dark:text-blue-300">

            {{ session('info') }}

        </div>

    @endif

    @if($errors->any())

        <div role="alert"
             class="mb-6 p-4 rounded-xl
                    bg-red-100 text-red-800
                    dark:bg-red-900/30 dark:text-red-300">

            @foreach($errors->all() as $error)

                <p>{{ $error }}</p>

            @endforeach

        </div>

    @endif

    {{-- ============================================
         MESSAGES NON LUS
    ============================================= --}}

    @if($unreadSupport > 0)

        <section class="mb-8 rounded-2xl
                        bg-primary/10 border border-primary/20
                        p-5 sm:p-6">

            <div class="flex flex-col sm:flex-row
                        sm:items-center justify-between gap-5 gp-flex-safe">

                <div class="flex items-center gap-4 gp-flex-safe">

                    <div class="relative w-12 h-12 shrink-0
                                bg-primary text-white rounded-xl
                                flex items-center justify-center gp-flex-safe">

                        <svg class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M4 4h16v12H9l-5 4V4Z"/>

                        </svg>

                        <span class="absolute -top-2 -right-2
                                     rounded-full bg-red-500
                                     text-white text-xs font-bold
                                     min-w-[22px] h-[22px]
                                     flex items-center justify-center px-1 gp-flex-safe">

                            {{ $unreadSupport > 99
                                ? '99+'
                                : $unreadSupport }}

                        </span>

                    </div>

                    <div>

                        <h2 class="font-bold text-dark dark:text-white">

                            {{ $tr(
                                'Nouveaux messages du support',
                                'New support messages'
                            ) }}

                        </h2>

                        <p class="{{ $mutedClass }} mt-1">

                            {{ $tr(
                                'Notre équipe vous a envoyé une réponse.',
                                'Our team has sent you a reply.'
                            ) }}

                        </p>

                    </div>

                </div>

                <a href="{{ route('support.index') }}"
                   class="{{ $primaryButton }}">

                    {{ $tr(
                        'Lire mes messages',
                        'Read my messages'
                    ) }}

                </a>

            </div>

        </section>

    @endif

    {{-- ============================================
         ALERTES COMMANDES
    ============================================= --}}

    @if($failedOrders > 0 || $blockedOrders > 0)

        <div class="mb-8 grid sm:grid-cols-2 gap-4 gp-break-content">

            @if($failedOrders > 0)

                <div class="rounded-2xl p-5 bg-red-50
                            dark:bg-red-900/20
                            border border-red-100
                            dark:border-red-800">

                    <p class="font-bold text-red-700
                              dark:text-red-400">

                        {{ $tr(
                            'Commandes échouées',
                            'Failed orders'
                        ) }} : {{ $failedOrders }}

                    </p>

                    <p class="text-sm text-red-600
                              dark:text-red-400 mt-2">

                        {{ $tr(
                            'Certains paiements n’ont pas abouti.',
                            'Some payments were unsuccessful.'
                        ) }}

                    </p>

                </div>

            @endif

            @if($blockedOrders > 0)

                <div class="rounded-2xl p-5 bg-amber-50
                            dark:bg-amber-900/20
                            border border-amber-100
                            dark:border-amber-800">

                    <p class="font-bold text-amber-700
                              dark:text-amber-400">

                        {{ $tr(
                            'Commandes bloquées',
                            'Blocked orders'
                        ) }} : {{ $blockedOrders }}

                    </p>

                    <p class="text-sm text-amber-700
                              dark:text-amber-400 mt-2">

                        {{ $tr(
                            'Contactez le support pour obtenir une assistance.',
                            'Contact support for assistance.'
                        ) }}

                    </p>

                    <a href="{{ route('support.index') }}"
                       class="inline-block mt-3 text-sm
                              font-bold text-amber-700
                              dark:text-amber-300 hover:underline">

                        {{ $tr(
                            'Contacter le support',
                            'Contact support'
                        ) }}

                    </a>

                </div>

            @endif

        </div>

    @endif

    {{-- ============================================
         MES COMMANDES ET LICENCES
    ============================================= --}}

    <section id="gp-orders" class="{{ $cardClass }} overflow-hidden mb-8">

        <header class="p-6 sm:p-8
                       border-b border-gray-100
                       dark:border-gray-700">

            <div class="flex flex-col sm:flex-row
                        sm:items-center justify-between gap-4 gp-flex-safe">

                <div>

                    <h2 class="text-2xl font-extrabold
                               text-dark dark:text-white">

                        {{ $tr(
                            'Mes commandes et licences',
                            'My orders and licenses'
                        ) }}

                    </h2>

                    <p class="{{ $mutedClass }} mt-2">

                        {{ $tr(
                            'Consultez vos achats et téléchargez GESTPHAR.',
                            'View your purchases and download GESTPHAR.'
                        ) }}

                    </p>

                </div>

                <span class="bg-primary/10 text-primary
                             px-4 py-2 rounded-xl
                             text-sm font-bold">

                    {{ $totalOrders }}

                    {{ $tr('Commande(s)', 'Order(s)') }}

                </span>

            </div>

        </header>

        @forelse($orders as $order)

            @php
                $statusLabel = match ($order->status) {
                    'paid' => $tr('Payée', 'Paid'),
                    'pending' => $tr('En attente', 'Pending'),
                    'failed' => $tr('Échouée', 'Failed'),
                    'blocked' => $tr('Bloquée', 'Blocked'),
                    'cancelled' => $tr('Annulée', 'Cancelled'),
                    'expired' => $tr('Expirée (commande)', 'Expired (order)'),
                    'requires_review' => $tr('Vérification nécessaire', 'Review required'),
                    default => $tr('Inconnu', 'Unknown'),
                };

                $statusColor = match ($order->status) {
                    'paid' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                    'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                    'requires_review' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                    'failed', 'blocked', 'expired' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                    default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                };

                $discountAmount = (float) ($order->discount_amount ?? 0);

                $originalAmount = (float) (
                    $order->original_amount ?? $order->amount
                );
            @endphp

            <article class="p-6 sm:p-8 border-b
                            border-gray-100 dark:border-gray-700
                            last:border-b-0">

                {{-- INFORMATIONS DE COMMANDE --}}

                <div class="flex flex-col sm:flex-row
                            sm:items-center justify-between
                            gap-4 mb-6 gp-flex-safe">

                    <div>

                        <div class="flex flex-wrap items-center
                                    gap-3 mb-2 gp-flex-safe">

                            <span class="font-bold text-dark
                                         dark:text-white break-all">

                                {{ $order->reference }}

                            </span>

                            <span class="px-3 py-1 rounded-full
                                         text-xs font-bold
                                         {{ $statusColor }}">

                                {{ $statusLabel }}

                            </span>

                        </div>

                        <p class="{{ $mutedClass }}">

                            {{ $order->created_at?->format(
                                'd/m/Y H:i'
                            ) }}
                            @if($order->isPaid() && $order->confirmation_source === 'manual')
                                <span class="block">{{ $tr('Confirmation administrative', 'Administrative confirmation') }}</span>
                            @elseif($order->isPaid() && $order->confirmation_source === 'simplypaye')
                                <span class="block">SimplyPaye</span>
                            @elseif($order->isPaid())
                                <span class="block">{{ $tr('Origine non renseignée', 'Source not recorded') }}</span>
                            @endif

                        </p>

                    </div>

                    <div>

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mb-1">

                            {{ $tr('Montant', 'Amount') }}

                        </p>

                        @if($discountAmount > 0)

                            <p class="text-sm line-through
                                      text-gray-400">

                                {{ $formatAmount(
                                    $originalAmount,
                                    $order->currency
                                ) }}

                                {{ $order->currency }}

                            </p>

                        @endif

                        <p class="text-xl font-extrabold
                                  text-dark dark:text-white">

                            {{ $formatAmount(
                                $order->amount,
                                $order->currency
                            ) }}

                            {{ $order->currency }}

                        </p>

                        @if($discountAmount > 0)

                            <p class="text-xs font-semibold
                                      text-emerald-600
                                      dark:text-emerald-400 mt-1">

                                {{ $tr('Réduction', 'Discount') }} :

                                -{{ $formatAmount(
                                    $discountAmount,
                                    $order->currency
                                ) }}

                                {{ $order->currency }}

                            </p>

                        @endif

                    </div>

                </div>

                {{-- ========================================
                     LICENCE DISPONIBLE
                ========================================= --}}

                @if($order->isPaid() && $order->license)

                    @php
                        $license = $order->license;

                        $stationBlocked = $license->isMachineBlocked();

                        $remainingResets = $license->remainingResets();

                        $licenseActive = $license->isActive();
                    @endphp

                    <div class="rounded-2xl
                                bg-slate-50 dark:bg-gray-900/50
                                border border-gray-100
                                dark:border-gray-700
                                p-5 sm:p-6 mb-5">

                        <div class="flex flex-wrap
                                    items-center justify-between
                                    gap-3 mb-4 gp-flex-safe">

                            <h3 class="font-bold text-dark
                                       dark:text-white">

                                {{ $tr(
                                    'Votre licence GESTPHAR',
                                    'Your GESTPHAR license'
                                ) }}

                            </h3>

                            @if(!$licenseActive)

                                <span class="bg-red-100 text-red-700
                                             dark:bg-red-900/30
                                             dark:text-red-400
                                             px-3 py-1 rounded-full
                                             text-xs font-bold">

                                    {{ $tr(
                                        $license->isExpired() ? 'Licence expirée' : 'Licence bloquée',
                                        $license->isExpired() ? 'Expired license' : 'License blocked'
                                    ) }}

                                </span>

                            @elseif($stationBlocked)

                                <span class="bg-red-100 text-red-700
                                             dark:bg-red-900/30
                                             dark:text-red-400
                                             px-3 py-1 rounded-full
                                             text-xs font-bold">

                                    {{ $tr(
                                        'Station bloquée',
                                        'Workstation blocked'
                                    ) }}

                                </span>

                            @elseif($license->hasMachine())

                                <span class="bg-green-100
                                             text-green-700
                                             dark:bg-green-900/30
                                             dark:text-green-400
                                             px-3 py-1 rounded-full
                                             text-xs font-bold">

                                    {{ $tr(
                                        'Activée',
                                        'Activated'
                                    ) }}

                                </span>

                            @else

                                <span class="bg-blue-100
                                             text-blue-700
                                             dark:bg-blue-900/30
                                             dark:text-blue-400
                                             px-3 py-1 rounded-full
                                             text-xs font-bold">

                                    {{ $tr(
                                        'Prête à activer',
                                        'Ready to activate'
                                    ) }}

                                </span>

                            @endif

                        </div>

                        {{-- CLÉ DE LICENCE --}}

                        @if($licenseActive && !$stationBlocked)

                            <div class="bg-white dark:bg-gray-800
                                        border border-gray-200
                                        dark:border-gray-700
                                        rounded-xl p-4 mb-5">

                                <p class="text-xs font-semibold
                                          text-gray-500
                                          dark:text-gray-400 mb-3">

                                    {{ $tr(
                                        'Clé de licence',
                                        'License key'
                                    ) }}

                                </p>

                                <div class="flex flex-wrap
                                            items-center gap-3 gp-flex-safe">

                                    <input id="license-{{ $order->id }}"
                                           type="password"
                                           value="{{ $license->license_key }}"
                                           readonly
                                           autocomplete="off"
                                           spellcheck="false"
                                           aria-label="{{ $tr(
                                               'Clé de licence',
                                               'License key'
                                           ) }}"
                                           class="flex-1 min-w-0 w-full
                                                  bg-transparent border-0
                                                  text-primary font-mono
                                                  font-bold text-sm sm:text-lg
                                                  outline-none gp-flex-safe">

                                    <button type="button"
                                            data-toggle-license="license-{{ $order->id }}"
                                            aria-pressed="false"
                                            class="px-3 py-2 rounded-lg
                                                   bg-gray-100 dark:bg-gray-700
                                                   dark:text-gray-200
                                                   text-xs font-bold
                                                   hover:text-primary transition">

                                        {{ $tr('Afficher', 'Show') }}

                                    </button>

                                    <button type="button"
                                            data-copy-license="license-{{ $order->id }}"
                                            class="px-3 py-2 rounded-lg
                                                   bg-primary/10 text-primary
                                                   text-xs font-bold
                                                   hover:bg-primary
                                                   hover:text-white transition">

                                        {{ $tr('Copier', 'Copy') }}

                                    </button>

                                </div>

                            </div>

                        @endif

                        {{-- INFORMATIONS DE LICENCE --}}

                        <div class="grid sm:grid-cols-3 gap-3 gp-break-content">

                            <div class="bg-white dark:bg-gray-800
                                        rounded-xl p-4">

                                <p class="text-xs text-gray-500
                                          dark:text-gray-400 mb-2">

                                    {{ $tr(
                                        'Réinitialisations restantes',
                                        'Remaining resets'
                                    ) }}

                                </p>

                                <p class="text-xl font-extrabold
                                          text-primary">

                                    {{ $remainingResets }}

                                </p>

                            </div>

                            <div class="bg-white dark:bg-gray-800
                                        rounded-xl p-4">

                                <p class="text-xs text-gray-500
                                          dark:text-gray-400 mb-2">

                                    {{ $tr(
                                        'Date d’activation',
                                        'Activation date'
                                    ) }}

                                </p>

                                <p class="text-sm font-bold
                                          text-dark dark:text-white">

                                    {{ $license->activated_at
                                        ? $license->activated_at->format('d/m/Y')
                                        : $tr(
                                            'Non activée',
                                            'Not activated'
                                        ) }}

                                </p>

                            </div>

                            <div class="bg-white dark:bg-gray-800
                                        rounded-xl p-4">

                                <p class="text-xs text-gray-500
                                          dark:text-gray-400 mb-2">

                                    {{ $tr(
                                        'Dernière réinitialisation',
                                        'Last reset'
                                    ) }}

                                </p>

                                <p class="text-sm font-bold
                                          text-dark dark:text-white">

                                    {{ $license->last_reset_at
                                        ? $license->last_reset_at->format('d/m/Y H:i')
                                        : $tr('Aucune', 'None') }}

                                </p>

                            </div>

                        </div>

                        @if(!$licenseActive || $stationBlocked)

                            <div role="alert"
                                 class="mt-4 rounded-xl p-4
                                        bg-red-50 dark:bg-red-900/20
                                        text-red-700 dark:text-red-400
                                        text-sm">

                                {{ $tr(
                                    $license->isExpired() ? 'Votre licence a expiré.' : 'Votre licence ou votre station est bloquée.',
                                    $license->isExpired() ? 'Your license has expired.' : 'Your license or workstation is blocked.'
                                ) }}

                            </div>

                        @endif

                    </div>

                @elseif($order->isPaid())

                    {{-- PAIEMENT CONFIRMÉ SANS LICENCE --}}

                    <div class="rounded-xl p-5 mb-5
                                bg-amber-50 dark:bg-amber-900/20
                                text-amber-700 dark:text-amber-400">

                        <p class="font-bold mb-2">

                            {{ $tr(
                                'Licence indisponible',
                                'License unavailable'
                            ) }}

                        </p>

                        <p class="text-sm">

                            {{ $tr(
                                'Votre paiement est confirmé. Aucune licence n’est actuellement associée à cette commande. Contactez le support si nécessaire.',
                                'Your payment is confirmed. No license is currently associated with this order. Contact support if needed.'
                            ) }}

                        </p>

                    </div>

                @elseif($order->status === 'blocked')

                    {{-- COMMANDE BLOQUÉE --}}

                    <div class="rounded-xl p-5 mb-5
                                bg-red-50 dark:bg-red-900/20
                                text-red-700 dark:text-red-400">

                        <p class="font-bold mb-2">

                            {{ $tr(
                                'Accès suspendu',
                                'Access suspended'
                            ) }}

                        </p>

                        <p class="text-sm">

                            {{ $tr(
                                'Cette commande est bloquée. Veuillez contacter le support GESTPHAR.',
                                'This order is blocked. Please contact GESTPHAR support.'
                            ) }}

                        </p>

                    </div>

                @endif

                {{-- ========================================
                     ACTIONS DE COMMANDE
                ========================================= --}}

                <div class="flex flex-wrap items-center gap-3 gp-flex-safe">

                    <a href="{{ route(
                        'checkout.success',
                        $order->reference
                    ) }}"
                       class="{{ $secondaryButton }}">

                        {{ $tr(
                            'Voir la commande',
                            'View order'
                        ) }}

                    </a>

                    @if($order->isPaid())

                        <a href="{{ route(
                            'checkout.receipt',
                            $order->reference
                        ) }}"
                           class="{{ $secondaryButton }}">

                            <svg class="w-4 h-4"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/>

                            </svg>

                            {{ $tr('Reçu PDF', 'PDF receipt') }}

                        </a>

                        @if(
                            $order->license
                            && $order->license->isActive()
                            && !$order->license->isMachineBlocked()
                            && !$order->license->isBlocked()
                        )

                            @if($order->license->canReset())

                                <a href="{{ route('reset.index') }}"
                                   class="{{ $outlineButton }}">

                                    {{ $tr(
                                        'Changer de station',
                                        'Change workstation'
                                    ) }}

                                </a>

                            @endif

                        @endif

                    @endif

                    <a href="{{ route('support.index') }}"
                       class="inline-flex items-center
                              justify-center px-5 py-3
                              rounded-xl border
                              border-gray-200 dark:border-gray-600
                              text-gray-600 dark:text-gray-300
                              text-sm font-semibold
                              hover:text-primary transition">

                        {{ $tr('Assistance', 'Support') }}

                    </a>

                </div>

            </article>

        @empty

            {{-- ========================================
                 AUCUNE COMMANDE
            ========================================= --}}

            <div class="px-6 py-14 sm:py-20 text-center">

                <div class="w-24 h-24 mx-auto mb-6
                            rounded-3xl bg-primary/10
                            text-primary flex items-center
                            justify-center gp-flex-safe">

                    <svg class="w-12 h-12"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.4">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M3 7h18v14H3zM3 7l3-4h12l3 4M9 11h6"/>

                    </svg>

                </div>

                <h3 class="text-xl font-bold
                           text-dark dark:text-white mb-3">

                    {{ $tr(
                        'Aucune commande associée',
                        'No associated orders'
                    ) }}

                </h3>

                <p class="max-w-lg mx-auto text-sm
                          text-gray-500 dark:text-gray-400
                          leading-relaxed mb-7">

                    {{ $tr(
                        'Vous avez déjà acheté GESTPHAR sans compte ? Utilisez la récupération sécurisée pour retrouver vos achats.',
                        'Already purchased GESTPHAR without an account? Use secure recovery to retrieve your purchases.'
                    ) }}

                </p>

                <div class="flex flex-col sm:flex-row
                            justify-center gap-3 gp-flex-safe">

                    <a href="{{ route('product.show') }}"
                       class="{{ $primaryButton }}">

                        {{ __('messages.discover') }}

                    </a>

                </div>

            </div>

        @endforelse

    </section>

    {{-- GB11_E_REVIEW_FORM --}}
    @if(!$user->is_admin && $reviewEligibleOrders->isNotEmpty())

        <section id="gp-client-reviews"
                 class="{{ $cardClass }} p-6 sm:p-8 mb-8">

            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-extrabold text-dark dark:text-white">
                    {{ $tr('Donner mon avis', 'Leave a review') }}
                </h2>
                <p class="{{ $mutedClass }} mt-2 text-sm">
                    {{ $tr(
                        'Cette fonctionnalité est réservée aux clients connectés ayant effectué un achat admissible.',
                        'This feature is reserved for signed-in customers with an eligible purchase.'
                    ) }}
                </p>
            </div>

            @if(session('review_status'))
                <div role="status"
                     class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
                    {{ session('review_status') }}
                </div>
            @endif

            @foreach($reviewEligibleOrders as $reviewOrder)

                @php
                    $existingReview = $reviewsByOrder->get($reviewOrder->id);
                @endphp

                <div class="rounded-2xl border border-gray-200 dark:border-gray-700 p-5 mb-4">

                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <p class="text-xs {{ $mutedClass }}">
                                {{ $tr('Commande admissible', 'Eligible purchase') }}
                            </p>
                            <p class="font-semibold text-dark dark:text-white break-all">
                                {{ $reviewOrder->reference }}
                            </p>
                        </div>

                        @if($existingReview)
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold
                                {{ $existingReview->status === \App\Models\Review::STATUS_APPROVED
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300'
                                    : ($existingReview->status === \App\Models\Review::STATUS_REJECTED
                                        ? 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'
                                        : 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300') }}">
                                {{ $existingReview->trashed() ? $tr('Avis archivé', 'Archived review') : $existingReview->getStatusLabel() }}
                            </span>
                        @endif
                    </div>

                    @if($existingReview)

                        <p class="text-sm {{ $mutedClass }}">
                            {{ $tr(
                                'Votre avis a déjà été enregistré pour cet achat. Un seul avis est accepté par commande.',
                                'A review has already been recorded for this purchase. Only one review is accepted per order.'
                            ) }}
                        </p>

                    @else

                        <form method="POST"
                              action="{{ route('reviews.store') }}"
                              class="space-y-4"
                              data-gp-review-form>
                            @csrf

                            <input type="hidden"
                                   name="order_id"
                                   value="{{ $reviewOrder->id }}">

                            <div>
                                <label for="gp-review-rating-{{ $reviewOrder->id }}"
                                       class="block text-sm font-semibold text-dark dark:text-white mb-2">
                                    {{ $tr('Votre note', 'Your rating') }}
                                </label>

                                <select id="gp-review-rating-{{ $reviewOrder->id }}"
                                        name="rating"
                                        required
                                        class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-dark dark:text-white px-4 py-3 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                                    <option value="">{{ $tr('Choisir une note', 'Choose a rating') }}</option>
                                    <option value="5" @selected(old('order_id') == $reviewOrder->id && old('rating') == '5')>★★★★★ — 5/5</option>
                                    <option value="4" @selected(old('order_id') == $reviewOrder->id && old('rating') == '4')>★★★★☆ — 4/5</option>
                                    <option value="3" @selected(old('order_id') == $reviewOrder->id && old('rating') == '3')>★★★☆☆ — 3/5</option>
                                    <option value="2" @selected(old('order_id') == $reviewOrder->id && old('rating') == '2')>★★☆☆☆ — 2/5</option>
                                    <option value="1" @selected(old('order_id') == $reviewOrder->id && old('rating') == '1')>★☆☆☆☆ — 1/5</option>
                                </select>

                                @error('rating')
                                    @if(old('order_id') == $reviewOrder->id)
                                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                    @endif
                                @enderror
                                @error('order_id')
                                    @if(old('order_id') == $reviewOrder->id)
                                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                    @endif
                                @enderror
                            </div>

                            <div>
                                <label for="gp-review-comment-{{ $reviewOrder->id }}"
                                       class="block text-sm font-semibold text-dark dark:text-white mb-2">
                                    {{ $tr('Votre commentaire (facultatif)', 'Your comment (optional)') }}
                                </label>

                                <textarea id="gp-review-comment-{{ $reviewOrder->id }}"
                                          name="comment"
                                          rows="4"
                                          maxlength="2000"
                                          class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-dark dark:text-white px-4 py-3 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                                          placeholder="{{ $tr('Partagez votre expérience avec GESTPHAR...', 'Share your experience with GESTPHAR...') }}">{{ old('order_id') == $reviewOrder->id ? old('comment') : '' }}</textarea>

                                @error('comment')
                                    @if(old('order_id') == $reviewOrder->id)
                                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                    @endif
                                @enderror
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>
                                </svg>
                                {{ $tr('Envoyer mon avis', 'Submit my review') }}
                            </button>
                        </form>

                    @endif

                </div>

            @endforeach

            <p class="text-xs {{ $mutedClass }}">
                {{ $tr(
                    'Les avis sont soumis à modération avant leur publication sur la page de présentation.',
                    'Reviews are moderated before publication on the product page.'
                ) }}
            </p>

        </section>

    @endif
    {{-- /GB11_E_REVIEW_FORM --}}

    <section class="{{ $cardClass }} p-6 mb-8" id="gp-downloads">
        <h2 class="text-xl font-bold mb-4">{{ $tr('Téléchargements', 'Downloads') }}</h2>
        <p class="{{ $mutedClass }} mb-4">{{ $tr('Les installateurs GESTPHAR (.exe) sont destinés aux ordinateurs Windows. Vous pouvez gérer votre compte depuis tout appareil compatible avec le portail.', 'GESTPHAR installers (.exe) are intended for Windows computers. You can manage your account from any device compatible with the portal.') }}</p>
        @forelse($orders->filter(fn ($order) => $order->isPaid() && $order->license && $order->license->isActive() && !$order->license->isBlocked() && !$order->license->isMachineBlocked()) as $downloadOrder)
            <div class="flex flex-wrap items-center justify-between gap-3 py-3 gp-flex-safe">
                <span class="min-w-0 break-all">{{ $downloadOrder->reference }}</span>
                <a class="{{ $primaryButton }}" href="{{ route('download.show', $downloadOrder->reference) }}">{{ $tr('Voir les versions disponibles', 'View available versions') }}</a>
            </div>
        @empty
            <p>{{ $tr('Aucun téléchargement autorisé.', 'No authorized downloads.') }}</p>
        @endforelse
    </section>
    <div class="mb-8">
        <a class="{{ $outlineButton }}" href="{{ route('recovery.index') }}">{{ $tr('Récupérer mes achats', 'Recover my purchases') }}</a>
        <p class="{{ $mutedClass }} mt-2">{{ $tr('La récupération par e-mail reste indisponible tant que le service de messagerie est désactivé.', 'Email recovery remains unavailable while the email service is disabled.') }}</p>
    </div>

    {{-- ============================================
         PROGRAMME DE FIDÉLITÉ
    ============================================= --}}

    @if($loyaltyEnabled && !$user->is_admin)

        <section id="loyalty"
                 class="{{ $cardClass }} p-6 sm:p-8
                        mb-8 scroll-mt-24">

            <div class="flex flex-wrap items-center
                        justify-between gap-4 mb-6 gp-flex-safe">

                <div class="flex items-center gap-4 gp-flex-safe">

                    <div class="w-14 h-14 shrink-0 rounded-2xl
                                bg-primary/10 text-primary
                                flex items-center justify-center gp-flex-safe">

                        <svg class="w-7 h-7"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M3 8h18v4H3zM5 12h14v9H5zM12 8v13M12 8C3 8 5 0 9 4l3 4M12 8c9 0 7-8 3-4l-3 4"/>

                        </svg>

                    </div>

                    <div>

                        <p class="text-xs font-bold uppercase
                                  tracking-widest text-primary mb-1">

                            {{ $tr(
                                'GESTPHAR FIDÉLITÉ',
                                'GESTPHAR LOYALTY'
                            ) }}

                        </p>

                        <h2 class="text-xl sm:text-2xl font-extrabold
                                   text-dark dark:text-white">

                            {{ $tr(
                                'Mon programme de fidélité',
                                'My loyalty program'
                            ) }}

                        </h2>

                    </div>

                </div>

                <span class="px-4 py-2 rounded-full
                             text-sm font-bold {{ $levelColor }}">

                    {{ $levelLabel }}

                </span>

            </div>

            @if($loyaltyAccount && !$loyaltyAccount->is_active)

                <div role="alert"
                     class="bg-amber-50 dark:bg-amber-900/20
                            text-amber-700 dark:text-amber-400
                            rounded-xl p-4 mb-6 text-sm">

                    {{ $tr(
                        'Votre compte de fidélité est suspendu. Contactez le support.',
                        'Your loyalty account is suspended. Contact support.'
                    ) }}

                </div>

            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 gp-break-content">

                <div class="bg-primary/10 rounded-2xl p-5">

                    <p class="text-sm text-gray-600 dark:text-gray-300">

                        {{ $tr(
                            'Points disponibles',
                            'Available points'
                        ) }}

                    </p>

                    <p class="text-3xl sm:text-4xl font-extrabold
                              text-primary mt-2">

                        {{ number_format(
                            $loyaltyPoints,
                            0,
                            $isFrench ? ',' : '.',
                            $isFrench ? ' ' : ','
                        ) }}

                    </p>

                </div>

                <div class="bg-slate-50 dark:bg-gray-900
                            rounded-2xl p-5">

                    <p class="{{ $mutedClass }}">

                        {{ $tr(
                            'Points cumulés',
                            'Lifetime points'
                        ) }}

                    </p>

                    <p class="text-3xl sm:text-4xl font-extrabold
                              text-dark dark:text-white mt-2">

                        {{ number_format(
                            $lifetimePoints,
                            0,
                            $isFrench ? ',' : '.',
                            $isFrench ? ' ' : ','
                        ) }}

                    </p>

                </div>

                <div class="bg-slate-50 dark:bg-gray-900
                            rounded-2xl p-5">

                    <p class="{{ $mutedClass }}">

                        {{ $tr(
                            'Niveau actuel',
                            'Current level'
                        ) }}

                    </p>

                    <p class="text-2xl font-extrabold text-primary mt-2">

                        {{ $levelLabel }}

                    </p>

                </div>

            </div>

            {{-- PROGRESSION DE FIDÉLITÉ --}}

            <div class="bg-slate-50 dark:bg-gray-900
                        rounded-2xl p-5 mb-6">

                @if($nextLevel)

                    <div class="flex flex-wrap justify-between
                                items-center gap-3 mb-4 gp-flex-safe">

                        <div>

                            <p class="text-sm font-bold
                                      text-dark dark:text-white">

                                {{ $tr(
                                    'Prochain niveau',
                                    'Next level'
                                ) }} : {{ $nextLevelLabel }}

                            </p>

                            <p class="text-xs text-gray-500
                                      dark:text-gray-400 mt-1">

                                {{ max(0, $nextLevel - $lifetimePoints) }}

                                {{ $tr(
                                    'points restants',
                                    'points remaining'
                                ) }}

                            </p>

                        </div>

                        <span class="text-sm font-bold text-primary">

                            {{ round($progress) }} %

                        </span>

                    </div>

                    <div role="progressbar"
                         aria-valuemin="0"
                         aria-valuemax="100"
                         aria-valuenow="{{ round($progress) }}"
                         aria-label="{{ $tr(
                             'Progression de fidélité',
                             'Loyalty progress'
                         ) }}"
                         class="w-full h-3 rounded-full
                                bg-gray-200 dark:bg-gray-700
                                overflow-hidden">

                        <div class="h-full bg-primary
                                    rounded-full transition-all"
                             style="width: {{ $progress }}%">

                        </div>

                    </div>

                @else

                    <p class="font-bold text-primary">

                        {{ $tr(
                            'Félicitations ! Vous avez atteint le niveau maximum.',
                            'Congratulations! You have reached the highest level.'
                        ) }}

                    </p>

                @endif

            </div>

            {{-- NIVEAUX DE FIDÉLITÉ --}}

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-8 gp-break-content gp-narrow-grid">

                @foreach([
                    ['name' => 'Bronze', 'points' => 0],
                    ['name' => $tr('Argent', 'Silver'), 'points' => 500],
                    ['name' => $tr('Or', 'Gold'), 'points' => 1000],
                    ['name' => $tr('Platine', 'Platinum'), 'points' => 2000],
                ] as $tier)

                    <div class="rounded-xl border p-4 text-center
                                {{ $lifetimePoints >= $tier['points']
                                    ? 'border-primary/30 bg-primary/5'
                                    : 'border-gray-100 dark:border-gray-700' }}">

                        <p class="font-bold text-dark dark:text-white">

                            {{ $tier['name'] }}

                        </p>

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mt-2">

                            {{ number_format(
                                $tier['points'],
                                0,
                                ',',
                                ' '
                            ) }} points

                        </p>

                        @if($lifetimePoints >= $tier['points'])

                            <p class="text-xs font-semibold
                                      text-primary mt-2">

                                {{ $tr('Atteint', 'Reached') }}

                            </p>

                        @endif

                    </div>

                @endforeach

            </div>

            {{-- HISTORIQUE DES POINTS --}}

            <h3 class="text-lg font-bold text-dark
                       dark:text-white mb-4">

                {{ $tr(
                    'Historique de mes points',
                    'My points history'
                ) }}

            </h3>

            <div class="overflow-x-auto rounded-xl
                        border border-gray-100 dark:border-gray-700 gp-responsive-table">

                <table class="w-full text-sm text-left">

                    <thead class="bg-slate-50 dark:bg-gray-900
                                  text-gray-600 dark:text-gray-300">

                        <tr>

                            <th scope="col" class="p-4">
                                Date
                            </th>

                            <th scope="col" class="p-4">

                                {{ $tr(
                                    'Opération',
                                    'Transaction'
                                ) }}

                            </th>

                            <th scope="col" class="p-4 text-right">
                                Points
                            </th>

                            <th scope="col" class="p-4 text-right">

                                {{ $tr(
                                    'Solde',
                                    'Balance'
                                ) }}

                            </th>

                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-100
                                  dark:divide-gray-700">

                        @forelse($loyaltyTransactions as $transaction)

                            <tr class="text-gray-700 dark:text-gray-300">

                                <td class="p-4 whitespace-nowrap">

                                    {{ $transaction->created_at?->format(
                                        $isFrench
                                            ? 'd/m/Y H:i'
                                            : 'm/d/Y H:i'
                                    ) }}

                                </td>

                                <td class="p-4">

                                    @if($transaction->type === 'purchase')

                                        {{ $tr(
                                            'Achat GESTPHAR confirmé',
                                            'Confirmed GESTPHAR purchase'
                                        ) }}

                                    @else

                                        {{ $transaction->description
                                            ?? $transaction->reference }}

                                    @endif

                                    <p class="text-xs text-gray-400 mt-1">

                                        {{ $transaction->reference }}

                                    </p>

                                </td>

                                <td class="p-4 text-right font-bold
                                           {{ $transaction->points > 0
                                               ? 'text-emerald-600 dark:text-emerald-400'
                                               : 'text-red-600 dark:text-red-400' }}">

                                    {{ $transaction->points > 0
                                        ? '+'
                                        : '' }}{{ $transaction->points }}

                                </td>

                                <td class="p-4 text-right font-semibold">

                                    {{ $transaction->balance_after }}

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="4"
                                    class="p-8 text-center
                                           text-gray-500 dark:text-gray-400">

                                    {{ $tr(
                                        'Aucune transaction de fidélité pour le moment.',
                                        'No loyalty transactions yet.'
                                    ) }}

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <p class="text-xs text-gray-500
                      dark:text-gray-400 mt-4">

                {{ $tr(
                    'Les dix dernières transactions sont affichées. Les points de fidélité ne sont pas convertibles en argent.',
                    'The last ten transactions are displayed. Loyalty points cannot be converted into cash.'
                ) }}

            </p>

        </section>

    @endif

    {{-- ============================================
         CHANGEMENT DE STATION
    ============================================= --}}

    <section class="bg-emerald-50 dark:bg-emerald-900/20
                    border border-emerald-100
                    dark:border-emerald-800
                    rounded-3xl p-6 sm:p-8 mb-8">

        <div class="flex flex-col sm:flex-row
                    sm:items-center justify-between gap-6 gp-flex-safe">

            <div class="flex items-start gap-4 gp-flex-safe">

                <div class="w-12 h-12 shrink-0 rounded-xl
                            bg-primary/10 text-primary
                            flex items-center justify-center gp-flex-safe">

                    <svg class="w-6 h-6"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.7">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4"/>

                    </svg>

                </div>

                <div>

                    <h3 class="font-bold text-emerald-800
                               dark:text-emerald-300 mb-2">

                        {{ $tr(
                            'Vous changez d’ordinateur ?',
                            'Changing your computer?'
                        ) }}

                    </h3>

                    <p class="text-sm leading-relaxed
                              text-emerald-700
                              dark:text-emerald-400 max-w-2xl">

                        {{ $tr(
                            'Vous pouvez réinitialiser votre licence selon les conditions prévues ou demander une intervention administrative. Un changement de station autorisé ne nécessite aucun nouvel achat.',
                            'You can reset your license under the applicable conditions or request administrative assistance. An authorized workstation transfer does not require another purchase.'
                        ) }}

                    </p>

                </div>

            </div>

            <a href="{{ route('reset.index') }}"
               class="{{ $primaryButton }} shrink-0">

                {{ $tr(
                    'Changer de station',
                    'Change workstation'
                ) }}

            </a>

        </div>

    </section>

    {{-- ============================================
         ASSISTANCE ET SÉCURITÉ
    ============================================= --}}

    <section class="grid md:grid-cols-2 gap-5 gp-break-content">

        {{-- ASSISTANCE CLIENT --}}

        <div class="bg-white dark:bg-gray-800
                    rounded-2xl p-6
                    border border-gray-100
                    dark:border-gray-700 shadow-sm">

            <div class="w-12 h-12 rounded-xl
                        bg-primary/10 text-primary
                        flex items-center justify-center mb-4 gp-flex-safe">

                <svg class="w-6 h-6"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="1.7">

                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M4 4h16v12H9l-5 4V4Z"/>

                </svg>

            </div>

            <h3 class="font-bold text-dark
                       dark:text-white mb-3">

                {{ $tr(
                    'Besoin d’assistance ?',
                    'Need assistance?'
                ) }}

            </h3>

            <p class="{{ $mutedClass }} leading-relaxed mb-5">

                {{ $tr(
                    'Contactez directement notre équipe depuis votre messagerie personnelle pour toute difficulté concernant vos achats, licences ou téléchargements.',
                    'Contact our team directly through your personal messaging area for assistance with purchases, licenses or downloads.'
                ) }}

            </p>

            <a href="{{ route('support.index') }}"
               class="{{ $primaryButton }} mb-4">

                {{ $tr(
                    'Ouvrir ma messagerie',
                    'Open my messages'
                ) }}

                @if($unreadSupport > 0)

                    <span class="bg-white/20 px-2 py-1
                                 rounded-full text-xs">

                        {{ $unreadSupport > 99
                            ? '99+'
                            : $unreadSupport }}

                    </span>

                @endif

            </a>

            @if(filled($supportEmail))

                <a href="mailto:{{ $supportEmail }}"
                   class="block text-sm font-semibold
                          text-primary hover:underline break-all">

                    {{ $supportEmail }}

                </a>

            @endif

            @if(filled($supportPhone))

                <p class="{{ $mutedClass }} mt-2">

                    {{ $supportPhone }}

                </p>

            @endif

        </div>

        {{-- SÉCURITÉ DU COMPTE --}}

        <div class="bg-white dark:bg-gray-800
                    rounded-2xl p-6
                    border border-gray-100
                    dark:border-gray-700 shadow-sm">

            <div class="w-12 h-12 rounded-xl
                        bg-primary/10 text-primary
                        flex items-center justify-center mb-4 gp-flex-safe">

                <svg class="w-6 h-6"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="1.7">

                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4"/>

                </svg>

            </div>

            <h3 class="font-bold text-dark
                       dark:text-white mb-3">

                {{ $tr(
                    'Sécurité de votre compte',
                    'Account security'
                ) }}

            </h3>

            <p class="{{ $mutedClass }} leading-relaxed mb-4">

                {{ $tr(
                    'Ne partagez jamais votre mot de passe, votre clé de licence, vos codes de sécurité ou vos liens personnels de récupération.',
                    'Never share your password, license key, security codes or personal recovery links.'
                ) }}

            </p>

            <a href="{{ route('settings') }}"
               class="{{ $outlineButton }}">

                {{ $tr(
                    'Gérer mes paramètres',
                    'Manage my settings'
                ) }}

            </a>

        </div>

    </section>

</div>

@endsection

@push('scripts')

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const isFrench = @json($isFrench);

        // ============================================
        // AFFICHER OU MASQUER LA CLÉ
        // ============================================

        document.querySelectorAll('[data-toggle-license]')
            .forEach(function (button) {

                button.addEventListener('click', function () {

                    const input = document.getElementById(
                        button.dataset.toggleLicense
                    );

                    if (!input) {
                        return;
                    }

                    const visible = input.type === 'text';

                    input.type = visible
                        ? 'password'
                        : 'text';

                    button.textContent = visible
                        ? (isFrench ? 'Afficher' : 'Show')
                        : (isFrench ? 'Masquer' : 'Hide');

                    button.setAttribute(
                        'aria-pressed',
                        String(!visible)
                    );

                });

            });

        // ============================================
        // COPIER LA CLÉ
        // ============================================

        document.querySelectorAll('[data-copy-license]')
            .forEach(function (button) {

                button.addEventListener('click', async function () {

                    const input = document.getElementById(
                        button.dataset.copyLicense
                    );

                    if (!input) {
                        return;
                    }

                    const originalLabel = isFrench
                        ? 'Copier'
                        : 'Copy';

                    try {

                        if (!navigator.clipboard) {
                            throw new Error('Clipboard unavailable');
                        }

                        await navigator.clipboard.writeText(
                            input.value
                        );

                        button.textContent = isFrench
                            ? 'Copiée !'
                            : 'Copied!';

                    } catch (error) {

                        input.type = 'text';

                        input.focus();

                        input.select();

                        button.textContent = isFrench
                            ? 'Ctrl + C'
                            : 'Press Ctrl + C';

                        const toggleButton = document.querySelector(
                            '[data-toggle-license="' + input.id + '"]'
                        );

                        if (toggleButton) {

                            toggleButton.textContent = isFrench
                                ? 'Masquer'
                                : 'Hide';

                            toggleButton.setAttribute(
                                'aria-pressed',
                                'true'
                            );

                        }

                    }

                    setTimeout(function () {

                        button.textContent = originalLabel;

                    }, 2500);

                });

            });

        // ============================================
        // MASQUER LES CLÉS LORSQUE LA PAGE EST CACHÉE
        // ============================================

        document.addEventListener('visibilitychange', function () {

            if (!document.hidden) {
                return;
            }

            document.querySelectorAll('[data-toggle-license]')
                .forEach(function (button) {

                    const input = document.getElementById(
                        button.dataset.toggleLicense
                    );

                    if (input) {

                        input.type = 'password';

                        button.textContent = isFrench
                            ? 'Afficher'
                            : 'Show';

                        button.setAttribute(
                            'aria-pressed',
                            'false'
                        );

                    }

                });

        });

    });

</script>

@endpush
