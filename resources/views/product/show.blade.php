@extends('layouts.app')

@section('title', $productTitle)

@section('content')

@php
    $video = $media->where('type', 'video')->first();

    $images = $media->where('type', 'image')->values();

    $reviewCount = $reviews->count();

    $averageRating = $reviewCount > 0
        ? number_format($reviews->avg('rating'), 1)
        : null;

    $features = \App\Models\Setting::localizedList(
        'checkout_features',
        [
            __('messages.checkout_feature_offline'),
            __('messages.checkout_feature_stock'),
            __('messages.checkout_feature_sales'),
            __('messages.checkout_feature_alerts'),
            __('messages.checkout_feature_invoice'),
            __('messages.checkout_feature_backup'),
            __('messages.checkout_feature_users'),
        ]
    );

    $feedback = $reviews->map(fn ($review) => [
        'type' => 'review',
        'record' => $review,
        'date' => $review->created_at,
    ])->concat(
        $testimonials->map(fn ($testimonial) => [
            'type' => 'testimonial',
            'record' => $testimonial,
            'date' => $testimonial->created_at,
        ])
    )->sortByDesc('date')->values();

    $isFrench = app()->getLocale() === 'fr';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 gp-wide-shell">


    <!-- Présentation principale -->
    <div class="grid grid-cols-1 lg:grid-cols-2
                gap-8 lg:gap-12 items-start gp-break-content">

        <!-- Galerie multimédia -->
        <section class="space-y-6 min-w-0">

            <!-- Présentation vidéo -->
            <div class="bg-white dark:bg-gray-800
                        rounded-3xl border border-slate-200
                        dark:border-gray-700 shadow-sm overflow-hidden">

                <div class="flex items-center justify-between
                            gap-3 p-5 sm:p-6 gp-flex-safe">

                    <div class="flex items-center gap-3 gp-flex-safe">

                        <div class="w-11 h-11 rounded-xl
                                    bg-primary/10 text-primary
                                    flex items-center justify-center gp-flex-safe">

                            <svg class="w-6 h-6" fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <rect x="3" y="5" width="18"
                                      height="14" rx="3"/>

                                <path stroke-linejoin="round"
                                      d="m10 9 5 3-5 3z"/>

                            </svg>

                        </div>

                        <h2 class="text-sm sm:text-base font-bold
                                   text-slate-900 dark:text-white">

                            {{ __('messages.product_video_title') }}

                        </h2>

                    </div>

                    @if($video)

                        <span class="inline-flex items-center gap-2
                                     bg-emerald-50 dark:bg-emerald-900/30
                                     text-emerald-600 dark:text-emerald-400
                                     px-3 py-1.5 rounded-full
                                     text-xs font-semibold">

                            <span class="w-2 h-2 rounded-full
                                         bg-emerald-500"></span>

                            {{ __('messages.product_published') }}

                        </span>

                    @endif

                </div>

                @if($video && $video->file_path)

                    <div class="aspect-video bg-black">

                        <video
                            controls
                            playsinline
                            preload="metadata"
                            class="w-full h-full object-contain"
                        >

                            <source
                                src="{{ Storage::disk('public')->url($video->file_path) }}"
                                type="video/mp4"
                            >

                        </video>

                    </div>

                @else

                    <div class="aspect-video bg-slate-50
                                dark:bg-gray-900 flex flex-col
                                items-center justify-center
                                text-center p-6 gp-flex-safe">

                        <div class="w-20 h-20 rounded-3xl
                                    bg-primary/10 text-primary
                                    flex items-center justify-center mb-5 gp-flex-safe">

                            <svg class="w-10 h-10" fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.5"
                                 aria-hidden="true">

                                <circle cx="12" cy="12" r="9"/>

                                <path stroke-linejoin="round"
                                      d="m10 8 6 4-6 4z"/>

                            </svg>

                        </div>

                        <p class="font-semibold text-slate-700
                                  dark:text-gray-300 mb-2">

                            {{ __('messages.product_video_placeholder') }}

                        </p>

                        <p class="text-xs sm:text-sm text-gray-500
                                  dark:text-gray-400">

                            {{ __('messages.product_video_unavailable') }}

                        </p>

                    </div>

                @endif

            </div>

            <!-- Galerie d'images -->
            <div class="bg-white dark:bg-gray-800
                        rounded-3xl border border-slate-200
                        dark:border-gray-700 shadow-sm p-5 sm:p-6">

                <div class="flex items-center justify-between
                            gap-3 mb-5 gp-flex-safe">

                    <h2 class="text-base font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.product_gallery') }}

                    </h2>

                    <span class="bg-slate-100 dark:bg-gray-700
                                 text-gray-500 dark:text-gray-300
                                 text-xs font-bold rounded-full
                                 px-3 py-1">

                        {{ $images->count() }}

                    </span>

                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 gp-break-content gp-narrow-grid">

                    @forelse($images as $image)

                        @if($image->file_path)

                            @php
                                $imageUrl = Storage::disk('public')
                                    ->url($image->file_path);
                            @endphp

                            <button
                                type="button"
                                data-gallery-image="{{ $imageUrl }}"
                                data-gallery-alt="{{ $image->title }}"
                                class="group relative aspect-square
                                       overflow-hidden rounded-2xl
                                       border border-slate-200
                                       dark:border-gray-700
                                       bg-slate-50 dark:bg-gray-900
                                       focus-visible:ring-2
                                       focus-visible:ring-primary"
                            >

                                <img
                                    src="{{ $imageUrl }}"
                                    alt="{{ $image->title }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover
                                           motion-safe:group-hover:scale-105
                                           transition-transform duration-300"
                                >

                                <span class="absolute bottom-2 right-2
                                             w-9 h-9 rounded-xl
                                             bg-black/50 text-white
                                             flex items-center justify-center
                                             backdrop-blur-sm gp-flex-safe">

                                    <svg class="w-5 h-5" fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         aria-hidden="true">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="M8 3H3v5m13-5h5v5
                                                 M3 16v5h5m13-5v5h-5"/>

                                    </svg>

                                </span>

                            </button>

                        @endif

                    @empty

                        @for($i = 1; $i <= 3; $i++)

                            <div class="aspect-square rounded-2xl
                                        border-2 border-dashed
                                        border-slate-200 dark:border-gray-700
                                        bg-slate-50 dark:bg-gray-900
                                        flex flex-col items-center
                                        justify-center gap-2
                                        text-gray-400 gp-flex-safe">

                                <svg class="w-8 h-8" fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.5"
                                     aria-hidden="true">

                                    <rect x="3" y="3" width="18"
                                          height="18" rx="3"/>

                                    <circle cx="8.5" cy="8.5" r="1.5"/>

                                    <path d="m21 15-5-5L5 21"/>

                                </svg>

                                <span class="text-xs font-medium">

                                    {{ __('messages.product_image', ['number' => $i]) }}

                                </span>

                            </div>

                        @endfor

                    @endforelse

                </div>

            </div>

        </section>

        <!-- Informations commerciales -->
        <section class="space-y-6 min-w-0">

            <!-- Version et évaluation -->
            <div class="flex flex-wrap items-center gap-3 gp-flex-safe">

                <span class="inline-flex items-center gap-2
                             bg-primary/10 text-primary
                             px-4 py-2 rounded-full
                             text-xs font-bold">

                    <span class="w-2 h-2 rounded-full bg-primary"></span>

                    {{ __('messages.product_version_label', [
                        'version' => $productVersion
                    ]) }}

                </span>

                <div class="inline-flex items-center gap-2
                            text-sm text-gray-500 dark:text-gray-400">

                    @if($reviewCount > 0)

                        <svg class="w-5 h-5 text-amber-400"
                             viewBox="0 0 24 24"
                             fill="currentColor"
                             aria-hidden="true">

                            <path d="m12 2 3.1 6.3 6.9 1
                                     -5 4.9 1.2 6.8
                                     -6.2-3.2-6.2 3.2
                                     1.2-6.8-5-4.9
                                     6.9-1z"/>

                        </svg>

                        {{ __('messages.product_rating_dynamic', [
                            'rating' => $averageRating,
                            'count' => $reviewCount
                        ]) }}

                    @else

                        {{ __('messages.product_not_rated') }}

                    @endif

                </div>

            </div>

            <!-- Titre et description -->
            <div>

                <div class="flex items-center gap-3 mb-5 gp-flex-safe">

                    <img
                        src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                        alt="GESTPHAR"
                        class="w-12 h-12 object-contain"
                    >

                    <span class="text-lg font-extrabold
                                 tracking-tight text-dark
                                 dark:text-white">

                        GEST<span class="text-primary">PHAR</span>

                    </span>

                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl
                           font-extrabold tracking-tight
                           text-slate-900 dark:text-white
                           leading-tight mb-5">

                    {{ $productTitle }}

                </h1>

                <p class="text-base sm:text-lg text-gray-600
                          dark:text-gray-300 leading-relaxed
                          whitespace-pre-line">

                    {{ $productDescription }}

                </p>

            </div>

            <!-- Prix et achat -->
<div class="bg-white dark:bg-gray-800
            rounded-3xl border border-slate-200
            dark:border-gray-700 shadow-sm
            p-5 sm:p-8 min-w-0">

    @php
        $gpPlans = \App\Services\LicensePricing::plans();

        $gpPlanLabels = $isFrench
            ? ['week' => 'Semaine', 'month' => 'Mois', 'year' => 'Année']
            : ['week' => 'Week', 'month' => 'Month', 'year' => 'Year'];
    @endphp

    <form id="gp-plan-selection"
          method="GET"
          action="{{ route('checkout.index') }}"
          class="space-y-4">

        <fieldset>

            <legend class="block text-sm font-semibold
                           text-gray-700 dark:text-gray-300 mb-3">

                {{ $isFrench ? 'Durée de la licence' : 'License duration' }}

            </legend>

            <div class="grid grid-cols-3 gap-2 sm:gap-3">

                @foreach(['week', 'month', 'year'] as $key)

                    <label class="cursor-pointer min-w-0">

                        <input type="radio"
                               name="plan"
                               value="{{ $key }}"
                               class="peer sr-only"
                               @disabled(!isset($gpPlans[$key]))
                               required>

                        <div class="px-2 py-4 rounded-2xl
                                    border-2 border-slate-200
                                    dark:border-gray-600
                                    peer-checked:border-primary
                                    peer-checked:bg-primary/5
                                    peer-focus-visible:ring-2
                                    peer-focus-visible:ring-primary
                                    peer-disabled:opacity-40
                                    text-center transition">

                            <span class="block text-sm sm:text-lg
                                         font-extrabold
                                         text-slate-900 dark:text-white">

                                {{ $gpPlanLabels[$key] }}

                            </span>

                        </div>

                    </label>

                @endforeach

            </div>

        </fieldset>

        <div id="gp-selected-prices"
             hidden
             aria-live="polite"
             class="text-center text-xs sm:text-sm
                    text-gray-500 dark:text-gray-400">

            <span id="gp-price-usd"></span>

            <span class="mx-2" aria-hidden="true">&bull;</span>

            <span id="gp-price-cdf"></span>

        </div>

        <button id="gp-buy-plan"
                type="submit"
                disabled
                class="w-full inline-flex items-center
                       justify-center gap-3
                       bg-primary text-white
                       px-5 py-4 rounded-2xl
                       font-bold text-sm sm:text-base
                       hover:bg-secondary transition
                       disabled:opacity-50
                       disabled:cursor-not-allowed">

            {{ __('messages.product_buy_btn') }}

            <svg class="w-5 h-5"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="2"
                 aria-hidden="true">

                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M5 12h14m-6-6 6 6-6 6"/>

            </svg>

        </button>

    </form>

    <script>
    (() => {
        const form = document.getElementById('gp-plan-selection');

        if (!form) return;

        const plans = @json($gpPlans);
        const locale = @json($isFrench ? 'fr-FR' : 'en-US');

        const prices = document.getElementById('gp-selected-prices');
        const usd = document.getElementById('gp-price-usd');
        const cdf = document.getElementById('gp-price-cdf');
        const button = document.getElementById('gp-buy-plan');

        const format = new Intl.NumberFormat(locale, {
            maximumFractionDigits: 2
        });

        function update() {

            const selected = form.querySelector(
                'input[name="plan"]:checked'
            );

            const plan = selected ? plans[selected.value] : null;

            const valid = Boolean(
                plan
                && Number.isFinite(Number(plan.USD))
                && Number.isFinite(Number(plan.CDF))
                && Number(plan.USD) > 0
                && Number(plan.CDF) > 0
            );

            prices.hidden = !valid;
            button.disabled = !valid;

            if (!valid) {
                usd.textContent = '';
                cdf.textContent = '';
                return;
            }

            usd.textContent = format.format(plan.USD) + ' USD';
            cdf.textContent = format.format(plan.CDF) + ' FC';
        }

        form.addEventListener('change', update);

        form.addEventListener('submit', event => {
            update();

            if (button.disabled) {
                event.preventDefault();
            }
        });

        form.reset();
        update();

        window.addEventListener('pageshow', update);
    })();
    </script>

</div>
<!-- Fonctionnalités administrables -->
            <div class="bg-white dark:bg-gray-800
                        rounded-3xl border border-slate-200
                        dark:border-gray-700 shadow-sm p-6 sm:p-8">

                <div class="flex items-center gap-3 mb-6 gp-flex-safe">

                    <div class="w-11 h-11 rounded-xl
                                bg-primary/10 text-primary
                                flex items-center justify-center gp-flex-safe">

                        <svg class="w-6 h-6" fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="m4 6 2 2 4-4M13 6h7
                                     M4 12l2 2 4-4M13 12h7
                                     M4 18l2 2 4-4M13 18h7"/>

                        </svg>

                    </div>

                    <h2 class="text-lg sm:text-xl font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.product_features') }}

                    </h2>

                </div>

                <ul class="space-y-3">

                    @foreach($features as $feature)

                        <li class="flex items-start gap-3
                                   p-3 rounded-xl
                                   bg-slate-50 dark:bg-gray-900/60 gp-flex-safe">

                            <span class="w-7 h-7 shrink-0
                                         rounded-full bg-primary/10
                                         text-primary flex items-center
                                         justify-center gp-flex-safe">

                                <svg class="w-4 h-4" fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="2.5"
                                     aria-hidden="true">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="m5 12 4 4L19 6"/>

                                </svg>

                            </span>

                            <span class="text-sm sm:text-base
                                         font-medium text-gray-700
                                         dark:text-gray-300
                                         leading-relaxed break-words">

                                {{ $feature }}

                            </span>

                        </li>

                    @endforeach

                </ul>

            </div>

        </section>

    </div>

    <!-- Avis et témoignages fusionnés -->
    <section id="customer-feedback"
             class="mt-16 sm:mt-24 scroll-mt-24">

        <!-- En-tête de la section -->
        <div class="flex flex-col sm:flex-row
                    sm:items-center justify-between
                    gap-5 mb-8 gp-flex-safe">

            <div class="flex items-center gap-4 gp-flex-safe">

                <div class="w-14 h-14 rounded-2xl
                            bg-primary/10 text-primary
                            flex items-center justify-center gp-flex-safe">

                    <svg class="w-7 h-7" fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.7"
                         aria-hidden="true">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M21 11a8 8 0 0 1-8 8H8
                                 l-5 3 1-6a8 8 0 0 1-1-5
                                 8 8 0 0 1 8-8h2a8 8 0 0 1 8 8Z"/>

                        <path stroke-linecap="round"
                              d="M8 10h8M8 14h5"/>

                    </svg>

                </div>

                <h2 class="text-2xl sm:text-3xl font-extrabold
                           tracking-tight text-slate-900
                           dark:text-white">

                    {{ __('messages.product_reviews') }}

                </h2>

            </div>

            @if($reviewCount > 0)

                <div class="inline-flex items-center gap-3
                            bg-white dark:bg-gray-800
                            border border-slate-200
                            dark:border-gray-700
                            rounded-2xl px-5 py-3 shadow-sm">

                    <svg class="w-7 h-7 text-amber-400"
                         viewBox="0 0 24 24"
                         fill="currentColor"
                         aria-hidden="true">

                        <path d="m12 2 3.1 6.3 6.9 1
                                 -5 4.9 1.2 6.8
                                 -6.2-3.2-6.2 3.2
                                 1.2-6.8-5-4.9
                                 6.9-1z"/>

                    </svg>

                    <div>

                        <p class="text-xl font-extrabold
                                  text-slate-900 dark:text-white">

                            {{ $averageRating }}/5

                        </p>

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400">

                            {{ $reviewCount }}
                            {{ __('messages.customer_reviews') }}

                        </p>

                    </div>

                </div>

            @endif

        </div>

        @if($feedback->isEmpty())

            <!-- Aucun avis ni témoignage -->
            <div class="bg-white dark:bg-gray-800
                        border border-slate-200
                        dark:border-gray-700
                        rounded-3xl shadow-sm
                        px-6 py-16 text-center">

                <div class="w-20 h-20 rounded-3xl
                            bg-primary/10 text-primary
                            flex items-center justify-center
                            mx-auto mb-5 gp-flex-safe">

                    <svg class="w-10 h-10" fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.5"
                         aria-hidden="true">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M21 11a8 8 0 0 1-8 8H8
                                 l-5 3 1-6a8 8 0 0 1-1-5
                                 8 8 0 0 1 8-8h2a8 8 0 0 1 8 8Z"/>

                    </svg>

                </div>

                <p class="text-sm sm:text-base text-gray-500
                          dark:text-gray-400">

                    {{ __('messages.product_no_reviews') }}

                </p>

            </div>

        @else

            <!-- Liste commune -->
            <div class="grid grid-cols-1 md:grid-cols-2
                        xl:grid-cols-3 gap-5 sm:gap-6 gp-break-content">

                @foreach($feedback as $item)

                    @php
                        $record = $item['record'];

                        $isReview = $item['type'] === 'review';

                        $clientName = $isReview
                            ? __('messages.client')
                            : ($record->client_name ?: __('messages.client'));

                        $content = $isReview
                            ? $record->comment
                            : $record->content;
                    @endphp

                    <article class="flex flex-col
                                    bg-white dark:bg-gray-800
                                    border border-slate-200
                                    dark:border-gray-700
                                    rounded-3xl p-6 shadow-sm
                                    hover:border-primary/30
                                    transition-colors gp-flex-safe">

                        <!-- Identité du client -->
                        <div class="flex items-center gap-3 mb-5 gp-flex-safe">

                            <div class="w-12 h-12 shrink-0
                                        rounded-2xl overflow-hidden
                                        bg-primary/10 text-primary
                                        flex items-center justify-center
                                        font-bold gp-flex-safe">

                                @if(!$isReview && $record->photo_path)

                                    <img
                                        src="{{ Storage::disk('public')->url($record->photo_path) }}"
                                        alt="{{ $clientName }}"
                                        loading="lazy"
                                        class="w-full h-full object-cover"
                                    >

                                @else

                                    {{ mb_strtoupper(mb_substr($clientName, 0, 1)) }}

                                @endif

                            </div>

                            <div class="min-w-0 flex-1 gp-flex-safe">

                                <h3 class="text-sm font-bold
                                           text-slate-900
                                           dark:text-white truncate">

                                    {{ $clientName }}

                                </h3>

                                <p class="text-xs text-gray-400 mt-1">

                                    {{ $record->created_at?->format(
                                        $isFrench ? 'd/m/Y' : 'm/d/Y'
                                    ) }}

                                </p>

                            </div>

                        </div>

                        <!-- Type de retour client -->
                        <div class="mb-4">

                            <span class="inline-flex items-center gap-2
                                         px-3 py-1.5 rounded-full
                                         bg-primary/10 text-primary
                                         text-xs font-semibold">

                                {{ $isReview
                                    ? __('messages.customer_review')
                                    : __('messages.customer_testimonial') }}

                            </span>

                        </div>

                        <!-- Note pour les avis uniquement -->
                        @if($isReview)

                            <div class="flex items-center gap-1 mb-4 gp-flex-safe"
                                 aria-label="{{ __('messages.review_rating') }} : {{ $record->rating }}/5">

                                @for($star = 1; $star <= 5; $star++)

                                    <svg class="w-5 h-5
                                                {{ $star <= $record->rating
                                                    ? 'text-amber-400'
                                                    : 'text-gray-200 dark:text-gray-600' }}"
                                         viewBox="0 0 24 24"
                                         fill="currentColor"
                                         aria-hidden="true">

                                        <path d="m12 2 3.1 6.3 6.9 1
                                                 -5 4.9 1.2 6.8
                                                 -6.2-3.2-6.2 3.2
                                                 1.2-6.8-5-4.9
                                                 6.9-1z"/>

                                    </svg>

                                @endfor

                                <span class="ml-2 text-xs font-bold
                                             text-gray-500
                                             dark:text-gray-400">

                                    {{ $record->rating }}/5

                                </span>

                            </div>

                        @endif

                        <!-- Commentaire ou témoignage -->
                        @if(filled($content))

                            <p class="text-sm text-gray-600
                                      dark:text-gray-300
                                      leading-relaxed
                                      whitespace-pre-line break-words">

                                {{ $content }}

                            </p>

                        @endif

                    </article>

                @endforeach

            </div>

        @endif

    </section>

</div>

<!-- Visionneuse d'images -->
<dialog
    id="gallery-dialog"
    aria-label="{{ __('messages.product_gallery') }}"
    class="fixed inset-0 m-auto w-[95vw] max-w-6xl
           max-h-[90vh] rounded-3xl bg-black
           p-0 overflow-hidden shadow-2xl
           backdrop:bg-black/80 backdrop:backdrop-blur-sm"
>

    <div class="relative">

        <button
            id="gallery-close"
            type="button"
            aria-label="{{ __('messages.close') }}"
            class="absolute top-4 right-4 z-10
                   w-11 h-11 rounded-xl
                   bg-white/20 text-white
                   flex items-center justify-center
                   hover:bg-white/30 transition gp-flex-safe"
        >

            <svg class="w-6 h-6" fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="2"
                 aria-hidden="true">

                <path stroke-linecap="round"
                      d="M6 6l12 12M18 6L6 18"/>

            </svg>

        </button>

        <img
            id="gallery-full-image"
            alt=""
            class="w-full max-h-[85vh] object-contain"
        >

    </div>

</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const dialog = document.getElementById('gallery-dialog');
        const fullImage = document.getElementById('gallery-full-image');
        const closeButton = document.getElementById('gallery-close');

        if (!dialog || !fullImage || !closeButton) {
            return;
        }

        document.querySelectorAll('[data-gallery-image]')
            .forEach(function (button) {

                button.addEventListener('click', function () {

                    fullImage.src = button.dataset.galleryImage;
                    fullImage.alt = button.dataset.galleryAlt || '';

                    if (typeof dialog.showModal === 'function') {
                        dialog.showModal();
                    } else {
                        window.location.href = button.dataset.galleryImage;
                    }

                });

            });

        closeButton.addEventListener('click', function () {
            dialog.close();
        });

        dialog.addEventListener('click', function (event) {

            if (event.target === dialog) {
                dialog.close();
            }

        });

        dialog.addEventListener('close', function () {
            fullImage.removeAttribute('src');
        });

    });
</script>

@endsection
