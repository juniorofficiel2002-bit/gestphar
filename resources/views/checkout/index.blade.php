@extends('layouts.app')

@section('title', __('messages.checkout_title'))

@section('content')

@php
    $isFrench = app()->getLocale() === 'fr';

    $selectedCurrency = old('currency', '');
    if (!in_array($selectedCurrency, ['CDF', 'USD'], true)) $selectedCurrency = '';
    $selectedPlan = old('plan', '');
    if (!is_string($selectedPlan) || !isset($availablePlans[$selectedPlan])) $selectedPlan = '';
    $emailValue = old('email', $customerEmail ?? '');

    $phoneValue = old('phone', $customerPhone ?? '');

    $phoneValue = preg_replace('/[^0-9]/', '', $phoneValue);

    if (str_starts_with($phoneValue, '243')) {
        $phoneValue = substr($phoneValue, 3);
    }

    if (str_starts_with($phoneValue, '0')) {
        $phoneValue = substr($phoneValue, 1);
    }
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8
            py-8 sm:py-12 lg:py-16 gp-wide-shell">

    <!-- Retour vers le produit -->


    <!-- En-tête -->
    <div class="text-center mb-10 sm:mb-12">

        <div class="w-16 h-16 mx-auto mb-5
                    rounded-2xl bg-primary/10
                    text-primary flex items-center justify-center gp-flex-safe">

            <svg class="w-8 h-8"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="1.7"
                 aria-hidden="true">

                <rect x="3" y="5" width="18"
                      height="14" rx="3"/>

                <path stroke-linecap="round"
                      d="M3 10h18M7 15h4"/>

            </svg>

        </div>

        <h1 class="text-3xl sm:text-4xl lg:text-5xl
                   font-extrabold tracking-tight
                   text-slate-900 dark:text-white">

            {{ __('messages.checkout_title') }}

        </h1>

        <div class="inline-flex items-center gap-2 mt-4
                    text-sm font-medium text-gray-500
                    dark:text-gray-400">

            <svg class="w-4 h-4 text-primary"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="1.8"
                 aria-hidden="true">

                <rect x="5" y="10" width="14"
                      height="11" rx="2"/>

                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

            </svg>

            {{ __('messages.checkout_secure_payment') }}

        </div>

    </div>

    <!-- Erreurs de validation -->
    @if($errors->any())

        <div role="alert"
             class="mb-8 p-5 rounded-2xl
                    bg-red-50 dark:bg-red-900/20
                    border border-red-200 dark:border-red-800
                    text-red-700 dark:text-red-400">

            <div class="flex items-start gap-3 gp-flex-safe">

                <svg class="w-6 h-6 shrink-0"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="1.8"
                     aria-hidden="true">

                    <circle cx="12" cy="12" r="9"/>

                    <path stroke-linecap="round"
                          d="M12 7v6M12 17h.01"/>

                </svg>

                <ul class="space-y-2 text-sm">

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        </div>

    @endif

    <!-- Contenu principal -->
    <div class="grid grid-cols-1 lg:grid-cols-2
                gap-6 lg:gap-8 items-start gp-break-content">

        <!-- Récapitulatif de l'achat -->
        <section class="relative overflow-hidden
                        bg-white dark:bg-gray-800
                        border border-slate-200
                        dark:border-gray-700
                        rounded-3xl shadow-sm">

            <div class="h-1.5 bg-gradient-to-r
                        from-emerald-400 via-primary to-teal-500">
            </div>

            <div class="p-6 sm:p-8">

                <!-- Titre du récapitulatif -->
                <p class="text-xs font-bold uppercase
                          tracking-widest text-gray-400
                          dark:text-gray-500 mb-6">

                    {{ __('messages.checkout_order_summary') }}

                </p>

                <!-- Logo et nom GESTPHAR -->
                <div class="flex items-center gap-4 mb-8 gp-flex-safe">

                    <div class="w-16 h-16 sm:w-20 sm:h-20
                                rounded-2xl bg-primary/5
                                border border-primary/10
                                flex items-center justify-center
                                shrink-0 gp-flex-safe">

                        <img
                            src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                            alt="GESTPHAR"
                            class="w-12 h-12 sm:w-14 sm:h-14
                                   object-contain"
                        >

                    </div>

                    <div class="min-w-0">

                        <h2 class="text-2xl sm:text-3xl
                                   font-extrabold tracking-tight
                                   text-slate-900 dark:text-white
                                   break-words">

                            {{ $siteName ?? 'GESTPHAR' }}

                        </h2>

                        <span class="inline-flex items-center
                                     gap-2 mt-2 px-3 py-1
                                     rounded-full bg-primary/10
                                     text-primary text-xs font-bold">

                            <span class="w-2 h-2 rounded-full
                                         bg-primary"></span>

                            {{ __('messages.product_version_label', [
                                'version' => $productVersion
                            ]) }}

                        </span>

                    </div>

                </div>

                <!-- Fonctionnalités administrables -->
                <div class="mb-8">

                    <h3 class="text-base sm:text-lg
                               font-bold text-slate-900
                               dark:text-white mb-5">

                        {{ __('messages.checkout_features') }}

                    </h3>

                    <ul class="space-y-3">

                        @foreach($features as $feature)

                            @if(filled(trim($feature)))

                                <li class="flex items-start gap-3
                                           p-3 rounded-xl
                                           bg-slate-50
                                           dark:bg-gray-900/60 gp-flex-safe">

                                    <span class="w-6 h-6 shrink-0
                                                 rounded-full
                                                 bg-primary/10
                                                 text-primary
                                                 flex items-center
                                                 justify-center gp-flex-safe">

                                        <svg class="w-4 h-4"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="2.5"
                                             aria-hidden="true">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  d="m5 12 4 4L19 6"/>

                                        </svg>

                                    </span>

                                    <span class="text-sm font-medium
                                                 text-gray-700
                                                 dark:text-gray-300
                                                 leading-relaxed
                                                 break-words">

                                        {{ trim($feature) }}

                                    </span>

                                </li>

                            @endif

                        @endforeach

                    </ul>

                </div>

                <!-- Licence et prix -->
                <div class="border-t border-slate-100
                            dark:border-gray-700 pt-6">

                    <p class="text-sm sm:text-base
                              font-bold text-slate-900
                              dark:text-white mb-4">

                        {{ $siteName ?? 'GESTPHAR' }}
                        &mdash;
                        {{ $isFrench ? 'Licence GESTPHAR' : 'GESTPHAR license' }}

                    </p>

                    <fieldset class="mb-5">
                        <legend class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">{{ $isFrench ? 'Durée de la licence' : 'License duration' }}</legend>
                        <div class="grid grid-cols-3 gap-2 sm:gap-3">
                            @foreach(['week', 'month', 'year'] as $key)
                                <label class="cursor-pointer">
                                    <input type="radio" name="plan" form="payment-form" value="{{ $key }}" class="peer sr-only" @checked($selectedPlan === $key) @disabled(!isset($availablePlans[$key])) required>
                                    <div class="p-4 rounded-2xl border-2 border-slate-200 dark:border-gray-600 peer-checked:border-primary peer-checked:bg-primary/5 peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-disabled:opacity-40 text-center transition">
                                        <span class="block text-sm sm:text-lg font-extrabold text-slate-900 dark:text-white">{{ ($isFrench ? ['week'=>'Semaine','month'=>'Mois','year'=>'Année'] : ['week'=>'Week','month'=>'Month','year'=>'Year'])[$key] }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="bg-primary/5
                                dark:bg-primary/10
                                border border-primary/10
                                rounded-2xl p-5 sm:p-6">

                        <p class="text-sm font-medium
                                  text-gray-500 dark:text-gray-400
                                  mb-3">

                            {{ __('messages.checkout_total') }}

                        </p>

                        <div class="flex flex-wrap
                                    items-baseline gap-2 gp-flex-safe"
                             aria-live="polite">

                            <span id="display-price"
                                  class="text-4xl sm:text-5xl
                                         font-extrabold
                                         tracking-tight text-primary">

                                —

                            </span>

                            <span id="display-currency"
                                  class="text-xl font-bold
                                         text-primary">



                            </span>

                        </div>

                        <p id="alternative-price"
                           class="text-sm text-gray-500
                                  dark:text-gray-400 mt-3">

                            {{ $isFrench ? 'Choisissez une durée et une devise.' : 'Choose a duration and currency.' }}

                        </p>

                    </div>

                </div>

            </div>

        </section>

        <!-- Formulaire de paiement -->
        <section class="bg-white dark:bg-gray-800
                        border border-slate-200
                        dark:border-gray-700
                        rounded-3xl shadow-sm overflow-hidden">

            <div class="p-6 sm:p-8">

                <div class="flex items-center gap-3 mb-8 gp-flex-safe">

                    <div class="w-12 h-12 rounded-xl
                                bg-primary/10 text-primary
                                flex items-center justify-center gp-flex-safe">

                        <svg class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <circle cx="12" cy="8" r="4"/>

                            <path stroke-linecap="round"
                                  d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                        </svg>

                    </div>

                    <h2 class="text-lg sm:text-xl font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.checkout_contact_info') }}

                    </h2>

                </div>

                <form id="payment-form"
                      method="POST"
                      action="{{ route('checkout.process') }}"
                      class="space-y-6">

                    @csrf
                    <!-- Choix de la devise -->
                    <fieldset>

                        <legend class="block text-sm font-semibold
                                       text-gray-700
                                       dark:text-gray-300 mb-3">

                            {{ __('messages.checkout_currency') }}

                        </legend>

                        <div class="grid grid-cols-2 gap-3 gp-break-content gp-narrow-grid">

                            @foreach(['CDF', 'USD'] as $currency)

                                <label class="cursor-pointer">

                                    <input
                                        type="radio"
                                        name="currency"
                                        value="{{ $currency }}"
                                        class="peer sr-only"
                                        @checked($selectedCurrency === $currency)
                                        required
                                    >

                                    <div class="p-4 rounded-2xl
                                                border-2
                                                border-slate-200
                                                dark:border-gray-600
                                                peer-checked:border-primary
                                                peer-checked:bg-primary/5
                                                peer-focus-visible:ring-2
                                                peer-focus-visible:ring-primary
                                                text-center transition">

                                        <span class="block text-lg
                                                     font-extrabold
                                                     text-slate-900
                                                     dark:text-white">

                                            {{ $currency }}

                                        </span>

                                        <span class="block text-xs
                                                     text-gray-500
                                                     dark:text-gray-400
                                                     mt-1">

                                            @if($currency === 'CDF')

                                                {{ $isFrench
                                                    ? 'Franc congolais'
                                                    : 'Congolese franc' }}

                                            @else

                                                {{ $isFrench
                                                    ? 'Dollar américain'
                                                    : 'US dollar' }}

                                            @endif

                                        </span>

                                    </div>

                                </label>

                            @endforeach

                        </div>

                    </fieldset>

                    <!-- Adresse e-mail -->
                    <div>

                        <label for="email"
                               class="block text-sm font-semibold
                                      text-gray-700
                                      dark:text-gray-300 mb-2">

                            {{ __('messages.checkout_email') }}

                        </label>

                        <div class="relative">

                            <div class="absolute inset-y-0 left-0
                                        pl-4 flex items-center
                                        pointer-events-none
                                        text-gray-400 gp-flex-safe">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <rect x="3" y="5"
                                          width="18" height="14"
                                          rx="2"/>

                                    <path d="m3 7 9 6 9-6"/>

                                </svg>

                            </div>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ $emailValue }}"
                                required
                                maxlength="255"
                                autocomplete="email"
                                placeholder="{{ __('messages.checkout_email_placeholder') }}"
                                class="w-full pl-12 pr-4 py-3.5
                                       rounded-xl bg-slate-50
                                       dark:bg-gray-900
                                       border border-slate-200
                                       dark:border-gray-600
                                       focus:border-primary
                                       focus:ring-2 focus:ring-primary/20
                                       outline-none text-sm
                                       text-slate-900 dark:text-white
                                       transition"
                            >

                        </div>

                        @error('email')

                            <p class="text-xs text-red-600
                                      dark:text-red-400 mt-2">

                                {{ $message }}

                            </p>

                        @enderror

                    </div>

                    <!-- Téléphone -->
                    <div>

                        <label for="phone"
                               class="block text-sm font-semibold
                                      text-gray-700
                                      dark:text-gray-300 mb-2">

                            {{ __('messages.checkout_phone') }}

                        </label>

                        <div class="flex items-center overflow-hidden
                                    rounded-xl border
                                    border-slate-200
                                    dark:border-gray-600
                                    bg-slate-50 dark:bg-gray-900
                                    focus-within:border-primary
                                    focus-within:ring-2
                                    focus-within:ring-primary/20
                                    transition gp-flex-safe">

                            <div class="flex items-center gap-2
                                        px-4 py-3.5 border-r
                                        border-slate-200
                                        dark:border-gray-600 gp-flex-safe">

                                <span class="text-lg"
                                      aria-hidden="true">

                                    🇨🇩

                                </span>

                                <span class="text-sm font-bold
                                             text-gray-600
                                             dark:text-gray-300">

                                    +243

                                </span>

                            </div>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="{{ $phoneValue }}"
                                required
                                inputmode="tel"
                                autocomplete="tel-national"
                                maxlength="20"
                                placeholder="812 345 678"
                                class="w-full min-w-0
                                       px-4 py-3.5
                                       bg-transparent
                                       outline-none text-sm
                                       text-slate-900
                                       dark:text-white"
                            >

                        </div>

                        @error('phone')

                            <p class="text-xs text-red-600
                                      dark:text-red-400 mt-2">

                                {{ $message }}

                            </p>

                        @enderror

                    </div>

                    <!-- Mode de paiement -->
                    <div class="rounded-2xl
                                bg-slate-50 dark:bg-gray-900/60
                                border border-slate-100
                                dark:border-gray-700 p-5">

                        <p class="text-sm font-semibold
                                  text-slate-900 dark:text-white
                                  mb-4">

                            {{ __('messages.checkout_payment_method') }}

                        </p>

                        <div class="grid grid-cols-3 gap-2 gp-break-content gp-narrow-grid">

                            <div class="flex items-center
                                        justify-center rounded-xl
                                        bg-white border
                                        border-slate-200 p-3 gp-flex-safe">

                                <span class="font-extrabold
                                             text-sm text-green-600">

                                    M-PESA

                                </span>

                            </div>

                            <div class="flex flex-col items-center
                                        justify-center rounded-xl
                                        bg-white border
                                        border-slate-200 p-3 gp-flex-safe">

                                <span class="font-extrabold
                                             text-sm text-orange-500">

                                    Orange

                                </span>

                                <span class="text-[10px]
                                             font-bold text-orange-500">

                                    Money

                                </span>

                            </div>

                            <div class="flex flex-col items-center
                                        justify-center rounded-xl
                                        bg-white border
                                        border-slate-200 p-3 gp-flex-safe">

                                <span class="font-extrabold
                                             text-sm text-red-600">

                                    airtel

                                </span>

                                <span class="text-[10px]
                                             font-bold text-red-600">

                                    money

                                </span>

                            </div>

                        </div>

                    </div>

                    <!-- Bouton de paiement -->

@include('components.gp-legal-acceptance', [
    'context' => 'checkout',
])
<button
                        type="submit"
                        id="submit-btn"
                        class="w-full inline-flex items-center
                               justify-center gap-3
                               bg-primary text-white
                               px-6 py-4 rounded-2xl
                               font-bold text-base sm:text-lg
                               hover:bg-secondary
                               shadow-lg shadow-primary/25
                               disabled:opacity-60
                               disabled:cursor-not-allowed
                               transition"
                    >

                        <svg id="payment-icon"
                             class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <rect x="5" y="10"
                                  width="14" height="11" rx="2"/>

                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                        </svg>

                        <svg id="payment-spinner"
                             class="hidden animate-spin w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             aria-hidden="true">

                            <circle class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"/>

                            <path class="opacity-75"
                                  fill="currentColor"
                                  d="M4 12a8 8 0 0 1 8-8V0
                                     C5.4 0 0 5.4 0 12h4z"/>

                        </svg>

                        <span id="payment-button-text">

                            {{ __('messages.pay_btn') }}

                        </span>

                    </button>

                    <p id="payment-status"
                       role="status"
                       aria-live="polite"
                       class="hidden text-center text-sm
                              text-gray-500 dark:text-gray-400">

                        {{ __('messages.checkout_processing') }}

                    </p>

                </form>

            </div>

            <!-- Pied de la carte -->
            <div class="flex items-center justify-center
                        gap-2 px-6 py-5
                        bg-slate-50 dark:bg-gray-900/50
                        border-t border-slate-100
                        dark:border-gray-700 gp-flex-safe">

                <svg class="w-5 h-5 text-primary"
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

                <span class="text-xs font-semibold
                             text-gray-500 dark:text-gray-400">

                    {{ __('messages.checkout_secure_payment') }}

                </span>

            </div>

        </section>

    </div>

</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const plans = @json($availablePlans);


        const locale = @json($isFrench ? 'fr-FR' : 'en-US');

        const processingText = @json(
            __('messages.checkout_processing')
        );

        const paymentText = @json(
            __('messages.pay_btn')
        );

        const form = document.getElementById('payment-form');

        const submitButton = document.getElementById('submit-btn');

        const buttonText = document.getElementById(
            'payment-button-text'
        );

        const paymentIcon = document.getElementById('payment-icon');

        const spinner = document.getElementById('payment-spinner');

        const paymentStatus = document.getElementById('payment-status');

        const displayPrice = document.getElementById('display-price');

        const displayCurrency = document.getElementById(
            'display-currency'
        );

        const alternativePrice = document.getElementById(
            'alternative-price'
        );

        let submitting = false;

        function formatPrice(amount) {

            return new Intl.NumberFormat(locale, {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            }).format(amount);

        }

        function updatePrice() {
            const plan = document.querySelector('input[name="plan"]:checked');
            const currency = document.querySelector('input[name="currency"]:checked');
            const prices = plan && plans[plan.value];
            const amount = prices && currency ? Number(prices[currency.value]) : 0;
            const ready = Number.isFinite(amount) && amount > 0;
            displayPrice.textContent = ready ? formatPrice(amount) : '—';
            displayCurrency.textContent = ready ? currency.value : '';
            alternativePrice.textContent = ready ? '' : (!plan ? @json($isFrench ? 'Choisissez une durée.' : 'Choose a duration.') : @json($isFrench ? 'Choisissez une devise.' : 'Choose a currency.'));
            submitButton.disabled = submitting || !ready;
            return ready;
        }
        document.querySelectorAll('input[name="plan"], input[name="currency"]').forEach(input => input.addEventListener('change', updatePrice));
        updatePrice();

        form.addEventListener('submit', function (event) {

            if (submitting || !updatePrice()) {

                event.preventDefault();

                return;

            }

            submitting = true;

            submitButton.disabled = true;

            buttonText.textContent = processingText;

            paymentIcon.classList.add('hidden');

            spinner.classList.remove('hidden');

            paymentStatus.classList.remove('hidden');

            form.setAttribute('aria-busy', 'true');

        });

        // Restaurer le formulaire si le navigateur revient
        // sur la page depuis son historique.
        window.addEventListener('pageshow', function () {

            submitting = false;

            updatePrice();

            buttonText.textContent = paymentText;

            paymentIcon.classList.remove('hidden');

            spinner.classList.add('hidden');

            paymentStatus.classList.add('hidden');

            form.removeAttribute('aria-busy');

        });

    });

</script>

@endsection