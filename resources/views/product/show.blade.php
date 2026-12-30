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

    <!-- Navigation -->
    <div class="mb-8">

        <a href="{{ route('home') }}"
           class="inline-flex items-center gap-2 text-sm
                  font-semibold text-gray-500 dark:text-gray-400
                  hover:text-primary transition">

            <svg class="w-4 h-4" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor"
                 stroke-width="2" aria-hidden="true">

                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M19 12H5m7 7-7-7 7-7"/>

            </svg>

            {{ __('messages.back') }}

        </a>

    </div>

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
            <div class="relative overflow-hidden
                        bg-white dark:bg-gray-800
                        rounded-3xl border border-primary/20
                        shadow-xl shadow-primary/5">

                <div class="h-1.5 bg-gradient-to-r
                            from-emerald-400 via-primary to-teal-500">
                </div>

                <div class="p-6 sm:p-8">

                    <p class="text-sm font-medium text-gray-500
                              dark:text-gray-400 mb-3">

                        {{ __('messages.product_price_label') }}

                    </p>

                    @php
                        $gpPlans = \App\Services\LicensePricing::plans();
                        $gpDefault = isset($gpPlans['year']) ? 'year' : array_key_first($gpPlans);
                    @endphp
                    @if($gpDefault !== null)
                    <label for="gp-plan" class="block mb-2 font-semibold">{{ $isFrench ? 'Durée de la licence' : 'License duration' }}</label>
                    <select id="gp-plan" class="w-full rounded-xl border p-3 mb-4 dark:bg-gray-800">
                    @foreach($gpPlans as $key=>$plan)
                        <option value="{{ $key }}" @selected($key===$gpDefault)>{{ ['week'=>$isFrench?'Une semaine':'One week','month'=>$isFrench?'Un mois':'One month','year'=>$isFrench?'Une année':'One year'][$key] }} — {{ $plan['days'] }} {{ $isFrench ? 'jours' : 'days' }}</option>
                    @endforeach
                    </select>
                    <p id="gp-plan-price" aria-live="polite" class="text-4xl font-bold mb-4">{{ number_format($gpPlans[$gpDefault]['CDF'],0) }} CDF</p>
                    <p id="gp-plan-usd" class="mb-6">{{ $gpPlans[$gpDefault]['USD'] }} USD</p>
                    <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const plans = @json($gpPlans);
                        const select = document.getElementById('gp-plan');
                        const link = document.getElementById('gp-buy-plan');
                        select.addEventListener('change', () => {
                            const plan = plans[select.value];
                            document.getElementById('gp-plan-price').textContent = new Intl.NumberFormat().format(plan.CDF) + ' CDF';
                            document.getElementById('gp-plan-usd').textContent = plan.USD + ' USD';
                            const url = new URL(link.href); url.searchParams.set('plan', select.value); link.href = url.toString();
                        });
                    });
                    </script>
                    <a id="gp-buy-plan" href="{{ route('checkout.index', ['plan'=>$gpDefault]) }}"
                       class="group w-full inline-flex items-center
                              justify-center gap-3 bg-primary
                              text-white px-6 py-4 rounded-2xl
                              font-bold text-base sm:text-lg
                              hover:bg-secondary transition
                              shadow-lg shadow-primary/25">

                        <svg class="w-6 h-6" fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M3 3h2l3 12h11l3-9H6"/>

                            <circle cx="9" cy="20" r="1"/>

                            <circle cx="19" cy="20" r="1"/>

                        </svg>

                        {{ __('messages.product_buy_btn') }}

                        <svg class="w-5 h-5
                                    motion-safe:group-hover:translate-x-1
                                    transition-transform"
                             fill="none" viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M5 12h14m-6-6 6 6-6 6"/>

                        </svg>

                    </a>
                    @else <p>{{ $isFrench ? 'Tarifs indisponibles' : 'Prices unavailable' }}</p> @endif

                </div>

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