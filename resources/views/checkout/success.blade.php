@extends('layouts.app')

@section('title', app()->getLocale() === 'en'
    ? 'Order confirmation'
    : 'Confirmation de commande')

@section('content')

@php
    $isFrench = app()->getLocale() !== 'en';

    $tr = fn ($fr, $en) => $isFrench ? $fr : $en;

    $isPaid = $order->isPaid();

    $isBlocked = $order->status === 'blocked';

    $isFailed = in_array(
        $order->status,
        ['failed', 'cancelled', 'canceled', 'expired'],
        true
    );

    $isPending = $order->status === 'pending';
    $isReview = $order->status === 'requires_review';
    $canRetry = $isFailed && in_array($order->status, ['failed', 'cancelled'], true)
        && $order->isRetryCandidate();
    $shouldRefresh = $isPending || $isReview || ($isPaid && !$order->license);

    $license = $order->license;

    $licenseBlocked = $license && !$license->is_active;

    $machineBlocked = $license && $license->isMachineBlocked();

    $hasLicense = $isPaid
        && $license
        && !$licenseBlocked
        && !$machineBlocked;

    $statusLabel = match (true) {
        $isBlocked => $tr('Bloquée', 'Blocked'),
        $isPaid => __('messages.paid'),
        $isFailed => $tr('Non abouti', 'Unsuccessful'),
        $isPending => __('messages.pending'),
        default => $tr('À vérifier', 'Under review'),
    };

    $statusColor = match (true) {
        $isBlocked, $isFailed => 'bg-red-500',
        $isPaid => 'bg-emerald-500',
        default => 'bg-amber-500',
    };

    $statusBadge = match (true) {
        $isBlocked, $isFailed => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
        $isPaid => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
        default => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
    };

    $formatAmount = fn ($amount) => number_format(
        (float) $amount,
        $order->currency === 'USD' ? 2 : 0,
        $isFrench ? ',' : '.',
        $isFrench ? ' ' : ','
    );

    $formattedAmount = $formatAmount($order->amount);

    $originalAmount = $order->original_amount ?? $order->amount;

    $discountAmount = (float) ($order->discount_amount ?? 0);

    $hasPromotion = $order->hasPromotion();

    $discountPercentage = $order->getDiscountPercentage();

    $primaryButton = 'w-full inline-flex items-center justify-center gap-3 bg-primary text-white px-6 py-4 rounded-2xl font-bold text-base hover:bg-secondary shadow-lg shadow-primary/25 transition';

    $secondaryButton = 'w-full inline-flex items-center justify-center gap-3 border border-slate-200 dark:border-gray-600 text-slate-700 dark:text-gray-200 px-6 py-3.5 rounded-xl font-semibold text-sm hover:bg-slate-50 dark:hover:bg-gray-700 transition';

    $mutedClass = 'text-sm text-gray-500 dark:text-gray-400';

    $valueClass = 'text-sm font-semibold text-slate-900 dark:text-white';
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6
            py-10 sm:py-16 lg:py-20">

    {{-- ============================================
         IDENTITÉ GESTPHAR
    ============================================= --}}

    <div class="flex items-center justify-center gap-3 mb-8 gp-flex-safe">

        <img src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
             alt="GESTPHAR"
             class="w-12 h-12 object-contain">

        <span class="text-2xl font-extrabold
                     tracking-tight text-dark dark:text-white">

            GEST<span class="text-primary">PHAR</span>

        </span>

    </div>

    {{-- ============================================
         NOTIFICATIONS
    ============================================= --}}

    @if(session('info'))

        <div role="status"
             class="mb-6 p-5 rounded-2xl
                    bg-blue-50 dark:bg-blue-900/20
                    border border-blue-200 dark:border-blue-800
                    text-blue-700 dark:text-blue-400 text-sm">

            {{ session('info') }}

        </div>

    @endif

    @if(session('success'))

        <div role="status"
             class="mb-6 p-5 rounded-2xl
                    bg-emerald-50 dark:bg-emerald-900/20
                    border border-emerald-200
                    dark:border-emerald-800
                    text-emerald-700 dark:text-emerald-400
                    text-sm">

            {{ session('success') }}

        </div>

    @endif

    @if($errors->any())

        <div role="alert"
             class="mb-6 p-5 rounded-2xl
                    bg-red-50 dark:bg-red-900/20
                    border border-red-200 dark:border-red-800
                    text-red-700 dark:text-red-400 text-sm">

            @foreach($errors->all() as $error)

                <p>{{ $error }}</p>

            @endforeach

        </div>

    @endif

    {{-- ============================================
         CARTE PRINCIPALE
    ============================================= --}}

    <section class="relative overflow-hidden
                    bg-white dark:bg-gray-800
                    rounded-3xl shadow-xl
                    border border-slate-200
                    dark:border-gray-700">

        <div class="h-1.5 {{ $statusColor }}"></div>

        <div class="p-6 sm:p-10">

            {{-- ====================================
                 ICÔNE ET STATUT
            ===================================== --}}

            <div class="text-center">

                <div class="relative w-24 h-24 mx-auto mb-6">

                    <div class="absolute inset-0
                                rounded-3xl rotate-6
                                {{ $statusBadge }}">

                    </div>

                    <div class="relative w-full h-full
                                rounded-3xl flex items-center
                                justify-center {{ $statusBadge }}">

                        @if($isBlocked)

                            <svg class="w-12 h-12"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 aria-hidden="true">

                                <rect x="5" y="10"
                                      width="14" height="11" rx="2"/>

                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                            </svg>

                        @elseif($isPaid)

                            <svg class="w-12 h-12"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 aria-hidden="true">

                                <circle cx="12" cy="12" r="9"/>

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="m8 12 3 3 5-6"/>

                            </svg>

                        @elseif($isFailed)

                            <svg class="w-12 h-12"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 aria-hidden="true">

                                <circle cx="12" cy="12" r="9"/>

                                <path stroke-linecap="round"
                                      d="m9 9 6 6m0-6-6 6"/>

                            </svg>

                        @else

                            <svg class="w-12 h-12"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 aria-hidden="true">

                                <circle cx="12" cy="12" r="9"/>

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M12 7v5l3 2"/>

                            </svg>

                        @endif

                    </div>

                </div>

                {{-- TITRE PRINCIPAL --}}

                <h1 class="text-2xl sm:text-4xl
                           font-extrabold tracking-tight
                           text-slate-900 dark:text-white mb-4">

                    @if($isBlocked)

                        {{ $tr(
                            'Commande bloquée',
                            'Order blocked'
                        ) }}

                    @elseif($isPaid)

                        {{ $tr(
                            'Paiement confirmé !',
                            'Payment confirmed!'
                        ) }}

                    @elseif($isFailed)

                        {{ $tr(
                            'Paiement non abouti',
                            'Payment unsuccessful'
                        ) }}

                    @elseif($isPending)

                        {{ $tr(
                            'En attente de paiement',
                            'Awaiting payment'
                        ) }}

                    @else

                        {{ $tr(
                            'Commande en cours de vérification',
                            'Order under review'
                        ) }}

                    @endif

                </h1>

                <p class="text-sm sm:text-base
                          text-gray-500 dark:text-gray-400
                          leading-relaxed">

                    @if($isBlocked)

                        {{ $tr(
                            'Cette commande nécessite une intervention de notre équipe.',
                            'This order requires assistance from our team.'
                        ) }}

                    @elseif($isPaid)

                        {{ $tr(
                            'Merci pour votre achat et votre confiance en GESTPHAR.',
                            'Thank you for your purchase and your trust in GESTPHAR.'
                        ) }}

                    @elseif($isFailed)

                        {{ $tr(
                            'Votre paiement n’a pas pu être finalisé.',
                            'Your payment could not be completed.'
                        ) }}

                    @elseif($isPending)

                        {{ $tr(
                            'Nous attendons la confirmation de votre paiement.',
                            'We are waiting for confirmation of your payment.'
                        ) }}

                    @else

                        {{ $tr(
                            'Veuillez contacter le support avant toute nouvelle tentative de paiement.',
                            'Please contact support before attempting another payment.'
                        ) }}

                    @endif

                </p>

            </div>

            {{-- ====================================
                 INFORMATIONS DE LA COMMANDE
            ===================================== --}}

            <div class="mt-8 rounded-2xl
                        bg-slate-50 dark:bg-gray-900/60
                        border border-slate-100
                        dark:border-gray-700 p-5 sm:p-6">

                <div class="space-y-5">

                    {{-- RÉFÉRENCE --}}

                    <div class="flex flex-wrap items-center
                                justify-between gap-3 gp-flex-safe">

                        <span class="{{ $mutedClass }}">

                            {{ __('messages.ref') }}

                        </span>

                        <span class="font-mono text-sm font-bold
                                     text-slate-900 dark:text-white
                                     break-all">

                            {{ $order->reference }}

                        </span>

                    </div>

                    {{-- DATE --}}

                    <div class="flex items-center
                                justify-between gap-3 gp-flex-safe">

                        <span class="{{ $mutedClass }}">

                            {{ __('messages.date') }}

                        </span>

                        <span class="{{ $valueClass }}">

                            {{ $order->created_at?->format(
                                $isFrench ? 'd/m/Y H:i' : 'm/d/Y H:i'
                            ) }}

                        </span>

                    </div>

                    {{-- PRODUIT --}}

                    <div class="flex items-center
                                justify-between gap-3 gp-flex-safe">

                        <span class="{{ $mutedClass }}">

                            {{ $tr('Produit', 'Product') }}

                        </span>

                        <span class="{{ $valueClass }}">

                            GESTPHAR

                        </span>

                    </div>

                    {{-- STATUT --}}

                    <div class="flex items-center
                                justify-between gap-3 gp-flex-safe">

                        <span class="{{ $mutedClass }}">

                            {{ __('messages.status') }}

                        </span>

                        <span class="inline-flex items-center
                                     gap-2 px-3 py-1.5
                                     rounded-full text-xs font-bold
                                     {{ $statusBadge }}">

                            <span class="w-2 h-2 rounded-full
                                         {{ $statusColor }}">

                            </span>

                            {{ $statusLabel }}

                        </span>

                    </div>

                    {{-- =================================
                         INFORMATIONS PROMOTIONNELLES
                    ================================== --}}

                    @if($hasPromotion)

                        <div class="pt-5 border-t
                                    border-slate-200
                                    dark:border-gray-700">

                            <div class="rounded-xl
                                        bg-emerald-50
                                        dark:bg-emerald-900/20
                                        border border-emerald-100
                                        dark:border-emerald-800
                                        p-4 mb-5">

                                <div class="flex items-center gap-3 gp-flex-safe">

                                    <svg class="w-6 h-6 shrink-0
                                                text-emerald-600
                                                dark:text-emerald-400"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         aria-hidden="true">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="M20 12l-8 8L3 11V3h8l9 9Z"/>

                                        <circle cx="7.5" cy="7.5" r="1"/>

                                    </svg>

                                    <div>

                                        <p class="font-bold text-sm
                                                  text-emerald-700
                                                  dark:text-emerald-400">

                                            {{ $isPaid
                                                ? $tr(
                                                    'Promotion appliquée',
                                                    'Promotion applied'
                                                )
                                                : $tr(
                                                    'Réduction enregistrée',
                                                    'Discount recorded'
                                                ) }}

                                        </p>

                                        <p class="text-xs
                                                  text-emerald-600
                                                  dark:text-emerald-400 mt-1">

                                            {{ $tr(
                                                'Réduction sur le prix initial',
                                                'Discount on the original price'
                                            ) }}

                                            : {{ number_format(
                                                $discountPercentage,
                                                2,
                                                $isFrench ? ',' : '.',
                                                ''
                                            ) }} %

                                        </p>

                                    </div>

                                </div>

                            </div>

                            <div class="space-y-4">

                                {{-- PRIX INITIAL --}}

                                <div class="flex items-center
                                            justify-between gap-3 gp-flex-safe">

                                    <span class="{{ $mutedClass }}">

                                        {{ $tr(
                                            'Prix initial',
                                            'Original price'
                                        ) }}

                                    </span>

                                    <span class="text-sm font-semibold
                                                 text-gray-500
                                                 dark:text-gray-400
                                                 line-through">

                                        {{ $formatAmount($originalAmount) }}
                                        {{ $order->currency }}

                                    </span>

                                </div>

                                {{-- CODE PROMOTIONNEL --}}

                                <div class="flex flex-wrap items-center
                                            justify-between gap-3 gp-flex-safe">

                                    <span class="{{ $mutedClass }}">

                                        {{ $tr(
                                            'Code promotionnel',
                                            'Promotion code'
                                        ) }}

                                    </span>

                                    <span class="px-3 py-1.5
                                                 rounded-lg
                                                 bg-primary/10
                                                 text-primary
                                                 text-xs font-mono
                                                 font-bold break-all">

                                        {{ $order->promotion_code }}

                                    </span>

                                </div>

                                {{-- MONTANT DE LA RÉDUCTION --}}

                                <div class="flex items-center
                                            justify-between gap-3 gp-flex-safe">

                                    <span class="{{ $mutedClass }}">

                                        {{ $tr(
                                            'Réduction',
                                            'Discount'
                                        ) }}

                                    </span>

                                    <span class="text-sm font-bold
                                                 text-emerald-600
                                                 dark:text-emerald-400">

                                        -{{ $formatAmount($discountAmount) }}
                                        {{ $order->currency }}

                                    </span>

                                </div>

                            </div>

                        </div>

                    @endif

                    {{-- =================================
                         MONTANT FINAL
                    ================================== --}}

                    <div class="pt-5 border-t
                                border-slate-200
                                dark:border-gray-700
                                flex items-center
                                justify-between gap-4 gp-flex-safe">

                        <span class="text-sm font-semibold
                                     text-gray-600
                                     dark:text-gray-300">

                            {{ $isPaid
                                ? $tr('Montant payé', 'Amount paid')
                                : __('messages.checkout_total') }}

                        </span>

                        <span class="text-xl sm:text-2xl
                                     font-extrabold text-primary">

                            {{ $formattedAmount }}
                            {{ $order->currency }}

                        </span>

                    </div>

                    @if($hasPromotion && $isPaid)

                        <p class="text-xs text-right
                                  text-emerald-600
                                  dark:text-emerald-400
                                  font-semibold">

                            {{ $tr(
                                'Vous avez économisé',
                                'You saved'
                            ) }}

                            {{ $formatAmount($discountAmount) }}
                            {{ $order->currency }}

                        </p>

                    @endif

                </div>

            </div>

            {{-- ====================================
                 COMMANDE BLOQUÉE
            ===================================== --}}

            @if($isBlocked)

                <div role="alert"
                     class="mt-8 rounded-2xl
                            bg-red-50 dark:bg-red-900/20
                            border border-red-200
                            dark:border-red-800 p-5 sm:p-6">

                    <h2 class="font-bold text-red-700
                               dark:text-red-400 mb-3">

                        {{ $tr(
                            'Accès temporairement suspendu',
                            'Access temporarily suspended'
                        ) }}

                    </h2>

                    <p class="text-sm leading-relaxed
                              text-red-700 dark:text-red-400">

                        {{ $tr(
                            'Votre commande est bloquée. Contactez le support GESTPHAR en indiquant votre référence de commande. N’effectuez pas un nouveau paiement pour résoudre cette situation.',
                            'Your order is blocked. Contact GESTPHAR support with your order reference. Do not make another payment to resolve this situation.'
                        ) }}

                    </p>

                    @auth

                        <a href="{{ route('support.index') }}"
                           class="mt-5 inline-flex items-center
                                  justify-center rounded-xl
                                  bg-red-600 hover:bg-red-700
                                  text-white px-5 py-3
                                  font-bold text-sm transition">

                            {{ $tr(
                                'Contacter le support',
                                'Contact support'
                            ) }}

                        </a>

                    @else

                        @if(Route::has('login'))

                            <a href="{{ route('login') }}"
                               class="mt-5 inline-flex items-center
                                      justify-center rounded-xl
                                      bg-red-600 hover:bg-red-700
                                      text-white px-5 py-3
                                      font-bold text-sm transition">

                                {{ $tr(
                                    'Se connecter pour contacter le support',
                                    'Sign in to contact support'
                                ) }}

                            </a>

                        @endif

                    @endauth

                </div>

            @endif

            {{-- ====================================
                 LICENCE DISPONIBLE
            ===================================== --}}

            @if($hasLicense)

                <div class="mt-8 rounded-2xl
                            bg-emerald-50
                            dark:bg-emerald-900/20
                            border border-emerald-200
                            dark:border-emerald-800
                            p-5 sm:p-6">

                    <div class="flex items-center gap-3 mb-5 gp-flex-safe">

                        <div class="w-10 h-10 rounded-xl
                                    bg-emerald-100
                                    dark:bg-emerald-900/40
                                    text-emerald-600
                                    dark:text-emerald-400
                                    flex items-center
                                    justify-center gp-flex-safe">

                            <svg class="w-6 h-6"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <circle cx="8" cy="8" r="4"/>

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="m11 11 9 9
                                         m-3-3 3-3
                                         m-6 0 3-3"/>

                            </svg>

                        </div>

                        <h2 class="text-lg font-bold
                                   text-emerald-800
                                   dark:text-emerald-300">

                            {{ $tr(
                                'Votre clé de licence',
                                'Your license key'
                            ) }}

                        </h2>

                    </div>

                    {{-- CLÉ DE LICENCE --}}

                    <div class="bg-slate-900 rounded-xl
                                p-4 sm:p-5">

                        <input id="license-key"
                               type="password"
                               value="{{ $license->license_key }}"
                               readonly
                               autocomplete="off"
                               spellcheck="false"
                               aria-label="{{ $tr(
                                   'Clé de licence',
                                   'License key'
                               ) }}"
                               class="w-full bg-transparent
                                      border-0 outline-none
                                      font-mono text-sm sm:text-lg
                                      font-bold text-emerald-400
                                      text-center tracking-wider">

                    </div>

                    {{-- AFFICHER ET COPIER --}}

                    <div class="grid grid-cols-2 gap-3 mt-4 gp-break-content gp-narrow-grid">

                        <button type="button"
                                id="toggle-license-btn"
                                aria-pressed="false"
                                class="inline-flex items-center
                                       justify-center gap-2
                                       rounded-xl px-4 py-3
                                       bg-white dark:bg-gray-800
                                       border border-emerald-200
                                       dark:border-emerald-800
                                       text-emerald-700
                                       dark:text-emerald-400
                                       font-semibold text-sm
                                       hover:bg-emerald-100
                                       dark:hover:bg-emerald-900/30
                                       transition">

                            <svg class="w-5 h-5"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <path d="M2 12s3.5-7 10-7
                                         10 7 10 7-3.5 7-10 7
                                         -10-7-10-7Z"/>

                                <circle cx="12" cy="12" r="3"/>

                            </svg>

                            <span id="toggle-license-text">

                                {{ $tr('Afficher', 'Show') }}

                            </span>

                        </button>

                        <button type="button"
                                id="copy-license-btn"
                                class="inline-flex items-center
                                       justify-center gap-2
                                       rounded-xl px-4 py-3
                                       bg-white dark:bg-gray-800
                                       border border-emerald-200
                                       dark:border-emerald-800
                                       text-emerald-700
                                       dark:text-emerald-400
                                       font-semibold text-sm
                                       hover:bg-emerald-100
                                       dark:hover:bg-emerald-900/30
                                       transition">

                            <svg class="w-5 h-5"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <rect x="8" y="8"
                                      width="12" height="12" rx="2"/>

                                <path d="M16 8V4H4v12h4"/>

                            </svg>

                            <span id="copy-license-text">

                                {{ $tr('Copier', 'Copy') }}

                            </span>

                        </button>

                    </div>

                    <p id="license-copy-status"
                       role="status"
                       aria-live="polite"
                       class="text-xs text-center
                              text-emerald-700
                              dark:text-emerald-400 mt-3">

                    </p>

                    <p class="mt-4 text-xs leading-relaxed
                              text-emerald-700
                              dark:text-emerald-400">

                        {{ $tr(
                            'Conservez cette clé dans un endroit sécurisé. Elle sera nécessaire pour activer GESTPHAR. Ne la communiquez à personne.',
                            'Keep this key in a safe place. You will need it to activate GESTPHAR. Do not share it with anyone.'
                        ) }}

                    </p>

                </div>

                {{-- TÉLÉCHARGEMENT DU LOGICIEL --}}

                <a href="{{ route(
                    'download.show',
                    $order->reference
                ) }}"
                   class="mt-6 {{ $primaryButton }}">

                    <svg class="w-6 h-6"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M12 3v12m-5-5 5 5 5-5
                                 M4 16v5h16v-5"/>

                    </svg>

                    {{ $tr(
                        'Télécharger GESTPHAR',
                        'Download GESTPHAR'
                    ) }}

                </a>

            @elseif($isPaid && $license)

                {{-- LICENCE OU STATION BLOQUÉE --}}

                <div role="alert"
                     class="mt-8 rounded-2xl
                            bg-red-50 dark:bg-red-900/20
                            border border-red-200
                            dark:border-red-800 p-5 sm:p-6">

                    <div class="flex items-start gap-3 gp-flex-safe">

                        <svg class="w-6 h-6 shrink-0
                                    text-red-600 dark:text-red-400"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <rect x="5" y="10"
                                  width="14" height="11" rx="2"/>

                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                        </svg>

                        <div>

                            <h2 class="font-bold text-red-700
                                       dark:text-red-400 mb-3">

                                {{ $licenseBlocked
                                    ? $tr(
                                        'Licence bloquée',
                                        'License blocked'
                                    )
                                    : $tr(
                                        'Station bloquée',
                                        'Workstation blocked'
                                    ) }}

                            </h2>

                            <p class="text-sm leading-relaxed
                                      text-red-700 dark:text-red-400">

                                {{ $tr(
                                    'Votre paiement est confirmé, mais l’accès à votre licence est suspendu. Contactez le support pour obtenir une assistance.',
                                    'Your payment is confirmed, but access to your license is suspended. Contact support for assistance.'
                                ) }}

                            </p>

                        </div>

                    </div>

                    @auth

                        <a href="{{ route('support.index') }}"
                           class="mt-5 {{ $secondaryButton }}">

                            {{ $tr(
                                'Contacter le support',
                                'Contact support'
                            ) }}

                        </a>

                    @endauth

                </div>

            @elseif($isPaid)

                {{-- PAIEMENT CONFIRMÉ SANS LICENCE --}}

                <div class="mt-8 rounded-2xl
                            bg-amber-50
                            dark:bg-amber-900/20
                            border border-amber-200
                            dark:border-amber-800
                            p-5 sm:p-6 text-center">

                    <p class="font-bold text-amber-700
                              dark:text-amber-400 mb-3">

                        {{ $tr(
                            'Votre licence est en cours de préparation',
                            'Your license is being prepared'
                        ) }}

                    </p>

                    <p class="text-sm text-amber-700
                              dark:text-amber-400">

                        {{ $tr(
                            'Votre paiement a été confirmé. Si votre licence reste indisponible, contactez notre équipe. Aucun nouveau paiement n’est nécessaire.',
                            'Your payment has been confirmed. If your license remains unavailable, contact our team. No additional payment is required.'
                        ) }}

                    </p>

                    <button type="button"
                            onclick="window.location.reload()"
                            class="mt-4 text-sm font-bold
                                   text-primary hover:underline">

                        {{ $tr(
                            'Actualiser la page',
                            'Refresh page'
                        ) }}

                    </button>

                </div>

            @endif

            {{-- ====================================
                 REÇU PDF
            ===================================== --}}

            @if($isPaid)

                <a href="{{ route(
                    'checkout.receipt',
                    $order->reference
                ) }}"
                   class="mt-4 {{ $secondaryButton }}">

                    <svg class="w-5 h-5"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.7"
                         aria-hidden="true">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M6 3h9l4 4v14H6z
                                 M14 3v5h5
                                 M9 13h7M9 17h7"/>

                    </svg>

                    {{ $tr(
                        'Télécharger ma facture PDF',
                        'Download my PDF receipt'
                    ) }}

                </a>

            @endif

            {{-- ====================================
                 PAIEMENT EN ATTENTE
            ===================================== --}}

            @if($isPending)

                <div class="mt-8 rounded-2xl
                            bg-amber-50
                            dark:bg-amber-900/20
                            border border-amber-200
                            dark:border-amber-800
                            p-5 sm:p-6">

                    <div class="flex items-start gap-3 gp-flex-safe">

                        <svg class="w-6 h-6 shrink-0
                                    text-amber-600
                                    dark:text-amber-400"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <circle cx="12" cy="12" r="9"/>

                            <path stroke-linecap="round"
                                  d="M12 7v5l3 2"/>

                        </svg>

                        <div>

                            <p class="font-bold
                                      text-amber-800
                                      dark:text-amber-300 mb-2">

                                {{ $tr(
                                    'Vérifiez votre téléphone',
                                    'Check your phone'
                                ) }}

                            </p>

                            <p class="text-sm leading-relaxed
                                      text-amber-700
                                      dark:text-amber-400">

                                {{ $tr(
                                    'Confirmez la demande de paiement Mobile Money sur votre téléphone. Si vous l’avez déjà validée, veuillez patienter.',
                                    'Confirm the Mobile Money payment request on your phone. If you have already approved it, please wait.'
                                ) }}

                            </p>

                            <p class="text-xs leading-relaxed
                                      text-amber-700
                                      dark:text-amber-400 mt-3">

                                {{ $tr(
                                    'Ne lancez pas une nouvelle demande de paiement tant que cette transaction n’est pas résolue.',
                                    'Do not initiate another payment request until this transaction is resolved.'
                                ) }}

                            </p>

                        </div>

                    </div>

                </div>

                {{-- VÉRIFICATION AUTOMATIQUE --}}

                <div id="refresh-status"
                     class="mt-6 flex items-center
                            justify-center gap-3
                            text-sm text-gray-500
                            dark:text-gray-400 gp-flex-safe"
                     role="status"
                     aria-live="polite">

                    <span class="w-4 h-4 rounded-full
                                 border-2 border-primary/20
                                 border-t-primary
                                 motion-safe:animate-spin">

                    </span>

                    {{ $tr(
                        'Actualisation automatique de votre commande...',
                        'Automatically refreshing your order status...'
                    ) }}

                </div>

                <button type="button"
                        onclick="window.location.reload()"
                        class="mt-5 {{ $secondaryButton }}">

                    {{ $tr(
                        'Vérifier maintenant',
                        'Check now'
                    ) }}

                </button>

                @auth

                    <a href="{{ route('support.index') }}"
                       class="mt-3 {{ $secondaryButton }}">

                        {{ $tr(
                            'Contacter le support',
                            'Contact support'
                        ) }}

                    </a>

                @endauth

            @endif

            {{-- ====================================
                 PAIEMENT ÉCHOUÉ
            ===================================== --}}

            @if($isFailed)

                <div class="mt-8 rounded-2xl
                            bg-red-50 dark:bg-red-900/20
                            border border-red-200
                            dark:border-red-800 p-5">

                    <p class="font-bold text-red-700
                              dark:text-red-400 mb-3">

                        {{ $tr(
                            'Votre paiement n’a pas abouti',
                            'Your payment was unsuccessful'
                        ) }}

                    </p>

                    <p class="text-sm text-red-700
                              dark:text-red-400 leading-relaxed">

                        {{ $tr(
                            'Vérifiez votre solde et votre historique Mobile Money avant de réessayer. Si votre compte a été débité, contactez le support.',
                            'Check your balance and Mobile Money transaction history before trying again. If your account was debited, contact support.'
                        ) }}

                    </p>

                </div>

                @if($canRetry)
                <a href="{{ route('checkout.index') }}"
                   class="mt-6 {{ $primaryButton }}">

                    {{ $tr(
                        'Réessayer le paiement',
                        'Try payment again'
                    ) }}

                </a>
                @else
                    <p role="status" class="mt-5 text-sm text-amber-700 dark:text-amber-400">
                        {{ $tr('Nouvelle tentative indisponible tant que la transaction précédente nécessite une vérification.', 'A new attempt is unavailable while the previous transaction requires review.') }}
                    </p>
                @endif

                @auth

                    <a href="{{ route('support.index') }}"
                       class="mt-3 {{ $secondaryButton }}">

                        {{ $tr(
                            'Contacter le support',
                            'Contact support'
                        ) }}

                    </a>

                @endauth

            @endif

            {{-- ====================================
                 STATUT NON RECONNU
            ===================================== --}}

            @if(!$isPaid && !$isPending && !$isFailed && !$isBlocked)

                <div role="alert"
                     class="mt-8 rounded-2xl
                            bg-amber-50 dark:bg-amber-900/20
                            border border-amber-200
                            dark:border-amber-800 p-5">

                    <p class="text-sm text-amber-700
                              dark:text-amber-400">

                        {{ $tr(
                            'Le statut de votre commande nécessite une vérification. Ne payez pas à nouveau avant d’avoir obtenu une confirmation.',
                            'Your order status requires verification. Do not pay again until you receive confirmation.'
                        ) }}

                    </p>

                    @auth

                        <a href="{{ route('support.index') }}"
                           class="mt-4 {{ $secondaryButton }}">

                            {{ $tr(
                                'Contacter le support',
                                'Contact support'
                            ) }}

                        </a>

                    @endauth

                </div>

            @endif

            {{-- ====================================
                 RÉCUPÉRATION DES ACHATS
            ===================================== --}}

            @guest
                @if($isPaid && $order->user_id === null)
                    <div class="mt-8 rounded-2xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-900/20 p-5">
                        <h3 class="font-bold">{{ $tr('Créez votre compte GESTPHAR', 'Create your GESTPHAR account') }}</h3>
                        <p class="text-sm mt-2">{{ $tr('Retrouvez vos achats et gérez vos licences après vérification de votre identité. La création du compte reste facultative.', 'Access your purchases and manage your licenses after identity verification. Creating an account is optional.') }}</p>
                        <div class="flex flex-wrap gap-4 mt-4">
                            @if(Route::has('register'))
                                <a class="font-bold text-primary underline" href="{{ route('register') }}">{{ $tr('Créer mon compte', 'Create my account') }}</a>
                            @endif
                            <a class="font-bold text-primary underline" href="{{ route('login') }}">{{ $tr('Me connecter', 'Sign in') }}</a>
                        </div>
                    </div>
                @endif

                <div class="mt-8 rounded-2xl
                            bg-slate-50 dark:bg-gray-900/50
                            border border-slate-100
                            dark:border-gray-700 p-5">

                    <div class="flex items-start gap-3 gp-flex-safe">

                        <svg class="w-6 h-6 shrink-0 text-primary"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <rect x="3" y="5"
                                  width="18" height="14" rx="2"/>

                            <path d="m3 7 9 6 9-6"/>

                        </svg>

                        <div>

                            <h3 class="font-bold text-sm
                                       text-slate-900
                                       dark:text-white mb-2">

                                {{ $tr(
                                    'Retrouver votre commande plus tard',
                                    'Find your order later'
                                ) }}

                            </h3>

                            <p class="text-xs leading-relaxed
                                      text-gray-500
                                      dark:text-gray-400">

                                {{ $tr(
                                    'Vous pourrez retrouver votre commande grâce à votre adresse e-mail et à notre système sécurisé de récupération des achats.',
                                    'You can retrieve your order using your email address and our secure purchase recovery system.'
                                ) }}

                            </p>

                            <a href="{{ route('recovery.index') }}"
                               class="inline-block mt-3
                                      text-sm font-bold
                                      text-primary hover:underline">

                                {{ $tr(
                                    'Récupérer mes achats',
                                    'Recover my purchases'
                                ) }}

                            </a>

                        </div>

                    </div>

                </div>

            @endguest

            {{-- ====================================
                 NAVIGATION
            ===================================== --}}

            <div class="mt-8 pt-6
                        border-t border-slate-100
                        dark:border-gray-700
                        flex flex-wrap items-center
                        justify-center gap-5 gp-flex-safe">

                

                @auth

                    <a href="{{ route('dashboard') }}"
                       class="text-sm font-bold
                              text-primary hover:underline">

                        {{ __('messages.dashboard') }}

                    </a>

                @endauth

            </div>

        </div>

    </section>

    {{-- ============================================
         RAPPEL DE SÉCURITÉ
    ============================================= --}}

    <div class="mt-6 flex items-center
                justify-center gap-2
                text-xs text-gray-500
                dark:text-gray-400 gp-flex-safe">

        <svg class="w-4 h-4 shrink-0 text-primary"
             fill="none"
             viewBox="0 0 24 24"
             stroke="currentColor"
             stroke-width="1.8"
             aria-hidden="true">

            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M12 22s8-4 8-11V5l-8-3-8 3v6
                     c0 7 8 11 8 11z
                     M9 12l2 2 4-4"/>

        </svg>

        {{ $tr(
            'Vos informations de commande sont protégées.',
            'Your order information is protected.'
        ) }}

    </div>

</div>

{{-- ================================================
     GESTION DE LA CLÉ DE LICENCE
================================================= --}}

@if($hasLicense)

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const license = document.getElementById(
                'license-key'
            );

            const toggleButton = document.getElementById(
                'toggle-license-btn'
            );

            const toggleText = document.getElementById(
                'toggle-license-text'
            );

            const copyButton = document.getElementById(
                'copy-license-btn'
            );

            const copyText = document.getElementById(
                'copy-license-text'
            );

            const copyStatus = document.getElementById(
                'license-copy-status'
            );

            const isFrench = @json($isFrench);

            if (
                !license
                || !toggleButton
                || !toggleText
                || !copyButton
                || !copyText
            ) {
                return;
            }

            function hideLicense() {

                license.type = 'password';

                toggleText.textContent = isFrench
                    ? 'Afficher'
                    : 'Show';

                toggleButton.setAttribute(
                    'aria-pressed',
                    'false'
                );

            }

            function showLicense() {

                license.type = 'text';

                toggleText.textContent = isFrench
                    ? 'Masquer'
                    : 'Hide';

                toggleButton.setAttribute(
                    'aria-pressed',
                    'true'
                );

            }

            // Afficher ou masquer la licence.

            toggleButton.addEventListener(
                'click',
                function () {

                    if (license.type === 'password') {

                        showLicense();

                    } else {

                        hideLicense();

                    }

                }
            );

            // Copier la licence.

            copyButton.addEventListener(
                'click',
                async function () {

                    try {

                        if (!navigator.clipboard) {

                            throw new Error(
                                'Clipboard unavailable'
                            );

                        }

                        await navigator.clipboard.writeText(
                            license.value
                        );

                        copyText.textContent = isFrench
                            ? 'Copiée !'
                            : 'Copied!';

                        if (copyStatus) {

                            copyStatus.textContent = isFrench
                                ? 'Votre clé de licence a été copiée.'
                                : 'Your license key has been copied.';

                        }

                    } catch (error) {

                        showLicense();

                        license.focus();

                        license.select();

                        copyText.textContent = 'Ctrl + C';

                        if (copyStatus) {

                            copyStatus.textContent = isFrench
                                ? 'Appuyez sur Ctrl + C pour copier la clé.'
                                : 'Press Ctrl + C to copy the key.';

                        }

                    }

                    setTimeout(function () {

                        copyText.textContent = isFrench
                            ? 'Copier'
                            : 'Copy';

                        if (copyStatus) {

                            copyStatus.textContent = '';

                        }

                    }, 3000);

                }
            );

            // Masquer la licence lorsque la page
            // n'est plus visible.

            document.addEventListener(
                'visibilitychange',
                function () {

                    if (document.hidden) {

                        hideLicense();

                    }

                }
            );

            window.addEventListener(
                'pagehide',
                hideLicense
            );

        });

    </script>

@endif

{{-- ================================================
     VÉRIFICATION AUTOMATIQUE DU PAIEMENT
================================================= --}}

@if($shouldRefresh)

    <script>

        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const refreshKey = @json(
                    'gestphar-payment-refresh-' . $order->reference
                );

                const isFrench = @json($isFrench);

                const maxRefreshes = 24;

                const refreshInterval = 5000;

                const status = document.getElementById(
                    'refresh-status'
                );

                let refreshTimer = null;

                try {

                    let refreshCount = Number(
                        sessionStorage.getItem(refreshKey) || 0
                    );

                    if (
                        !Number.isFinite(refreshCount)
                        || refreshCount < 0
                    ) {

                        refreshCount = 0;

                    }

                    if (refreshCount >= maxRefreshes) {

                        if (status) {

                            status.textContent = isFrench

                                ? 'La mise à jour prend plus de temps que prévu. Actualisez cette page ou contactez le support.'

                                : 'The update is taking longer than expected. Refresh this page or contact support.';

                        }

                        return;

                    }

                    function scheduleRefresh() {

                        if (
                            document.hidden
                            || refreshTimer !== null
                        ) {

                            return;

                        }

                        refreshTimer = setTimeout(
                            function () {

                                refreshTimer = null;

                                if (document.hidden) {

                                    return;

                                }

                                try {

                                    sessionStorage.setItem(
                                        refreshKey,
                                        String(refreshCount + 1)
                                    );

                                    window.location.reload();

                                } catch (error) {

                                    if (status) {

                                        status.textContent = isFrench

                                            ? 'Utilisez le bouton pour vérifier votre paiement.'

                                            : 'Use the button to check your payment.';

                                    }

                                }

                            },
                            refreshInterval
                        );

                    }

                    scheduleRefresh();

                    document.addEventListener(
                        'visibilitychange',
                        function () {

                            if (document.hidden) {

                                if (refreshTimer !== null) {

                                    clearTimeout(refreshTimer);

                                    refreshTimer = null;

                                }

                            } else {

                                scheduleRefresh();

                            }

                        }
                    );

                    window.addEventListener(
                        'pagehide',
                        function () {

                            if (refreshTimer !== null) {

                                clearTimeout(refreshTimer);

                                refreshTimer = null;

                            }

                        }
                    );

                } catch (error) {

                    if (status) {

                        status.textContent = isFrench

                            ? 'Utilisez le bouton pour vérifier votre paiement.'

                            : 'Use the button to check your payment.';

                    }

                }

            }
        );

    </script>

@else

    <script>

        try {

            sessionStorage.removeItem(
                @json(
                    'gestphar-payment-refresh-' . $order->reference
                )
            );

        } catch (error) {

            // Le stockage du navigateur peut être indisponible.

        }

    </script>

@endif

@endsection