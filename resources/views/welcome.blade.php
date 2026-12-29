@extends('layouts.app')

@section('title', __('messages.title'))

@section('content')

@php
    $features = [
        [
            'title' => \App\Models\Setting::localized('home_feat_offline_title', __('messages.feat_offline_title')),
            'description' => \App\Models\Setting::localized('home_feat_offline_desc', __('messages.feat_offline_desc')),
            'icon' => 'M13 2 3 14h9l-1 8 10-12h-9l1-8z',
        ],
        [
            'title' => \App\Models\Setting::localized('home_feat_secure_title', __('messages.feat_secure_title')),
            'description' => \App\Models\Setting::localized('home_feat_secure_desc', __('messages.feat_secure_desc')),
            'icon' => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4',
        ],
        [
            'title' => \App\Models\Setting::localized('home_feat_complete_title', __('messages.feat_complete_title')),
            'description' => \App\Models\Setting::localized('home_feat_complete_desc', __('messages.feat_complete_desc')),
            'icon' => 'M3 3v18h18 M8 16v-4 M13 16V8 M18 16V4',
        ],
    ];
@endphp

<div class="relative overflow-hidden">

    <!-- Arrière-plan décoratif -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none"
         aria-hidden="true">

        <div class="absolute top-0 left-1/2 -translate-x-1/2
                    w-[600px] h-[600px] max-w-full
                    bg-primary/5 rounded-full blur-3xl">
        </div>

        <div class="absolute top-40 -left-40 w-80 h-80
                    bg-emerald-400/5 rounded-full blur-3xl">
        </div>

        <div class="absolute top-20 -right-40 w-80 h-80
                    bg-teal-400/5 rounded-full blur-3xl">
        </div>

    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8
                pt-12 sm:pt-20 lg:pt-28 pb-16 sm:pb-24">

        <!-- Présentation principale -->
        <section class="max-w-5xl mx-auto text-center">

            <!-- Badge GESTPHAR -->
            <div class="inline-flex items-center gap-3
                        bg-white/80 dark:bg-gray-800/80
                        border border-slate-200 dark:border-gray-700
                        rounded-full px-4 py-2 mb-8
                        shadow-sm backdrop-blur-md">

                <img
                    src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                    alt="GESTPHAR"
                    class="w-6 h-6 object-contain"
                >

                <span class="text-xs sm:text-sm font-bold
                             tracking-wider text-slate-700
                             dark:text-gray-200">

                    GESTPHAR

                </span>

                <span class="w-1 h-1 rounded-full
                             bg-slate-300 dark:bg-gray-600">
                </span>

                <span class="text-xs sm:text-sm font-semibold
                             text-primary">

                    {{ \App\Models\Setting::localized('home_feat_offline_title', __('messages.feat_offline_title')) }}

                </span>

            </div>

            <!-- Titre principal bilingue -->
            <h1 class="text-4xl sm:text-5xl md:text-6xl lg:text-7xl
                       font-extrabold text-slate-900 dark:text-white
                       leading-tight tracking-tight break-words
                       transition-colors duration-300">

                <span class="block">

                    {{ $homeTitle }}

                </span>

                <span class="block mt-2 text-primary">

                    {{ $homeSubtitle }}

                </span>

            </h1>

            <!-- Description bilingue -->
            <p class="max-w-3xl mx-auto mt-6 sm:mt-8
                      text-base sm:text-lg lg:text-xl
                      text-gray-600 dark:text-gray-300
                      leading-relaxed transition-colors duration-300">

                {{ $homeDescription }}

            </p>

            <!-- Bouton principal -->
            <div class="flex flex-col sm:flex-row items-center
                        justify-center gap-4 mt-9 sm:mt-12 gp-flex-safe">

                <a href="{{ route('product.show') }}"
                   class="group w-full sm:w-auto inline-flex
                          items-center justify-center gap-3
                          bg-primary text-white
                          px-8 sm:px-10 py-4 sm:py-5
                          rounded-2xl font-bold text-base sm:text-lg
                          shadow-xl shadow-primary/25
                          hover:bg-secondary hover:shadow-primary/35
                          motion-safe:hover:-translate-y-1
                          focus-visible:outline-none
                          focus-visible:ring-2
                          focus-visible:ring-primary
                          focus-visible:ring-offset-4
                          dark:focus-visible:ring-offset-gray-900
                          transition duration-300">

                    {{ \App\Models\Setting::localized('home_hero_btn', __('messages.hero_btn')) }}

                    <svg
                        class="w-5 h-5 sm:w-6 sm:h-6
                               motion-safe:group-hover:translate-x-1
                               transition-transform"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M5 12h14m-6-6 6 6-6 6"/>

                    </svg>

                </a>

            </div>

            <!-- Indicateurs des avantages -->
            <div class="flex flex-wrap items-center justify-center
                        gap-x-6 gap-y-3 mt-8 sm:mt-10
                        text-xs sm:text-sm font-medium
                        text-gray-500 dark:text-gray-400 gp-flex-safe">

                @foreach($features as $feature)

                    <div class="inline-flex items-center gap-2">

                        <svg class="w-4 h-4 text-primary shrink-0"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2.5"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="m5 12 4 4L19 6"/>

                        </svg>

                        {{ $feature['title'] }}

                    </div>

                @endforeach

            </div>

        </section>

        <!-- Séparateur décoratif -->
        <div class="flex items-center justify-center
                    gap-2 mt-16 sm:mt-20 gp-flex-safe"
             aria-hidden="true">

            <span class="w-12 h-px bg-slate-200
                         dark:bg-gray-700">
            </span>

            <span class="w-2 h-2 rounded-full bg-primary">
            </span>

            <span class="w-12 h-px bg-slate-200
                         dark:bg-gray-700">
            </span>

        </div>

        <!-- Avantages du logiciel -->
        <section class="grid grid-cols-1 md:grid-cols-3
                        gap-5 sm:gap-6 lg:gap-8
                        mt-10 sm:mt-14 gp-break-content">

            @foreach($features as $feature)

                <article class="group relative overflow-hidden
                                bg-white dark:bg-gray-800
                                rounded-3xl p-6 sm:p-8
                                border border-slate-200/80
                                dark:border-gray-700
                                shadow-sm
                                hover:border-primary/30
                                hover:shadow-xl
                                hover:shadow-primary/5
                                motion-safe:hover:-translate-y-1
                                transition duration-300">

                    <!-- Décoration de la carte -->
                    <div class="absolute -top-16 -right-16
                                w-40 h-40 rounded-full
                                bg-primary/5
                                group-hover:bg-primary/10
                                pointer-events-none
                                transition-colors duration-300">
                    </div>

                    <div class="relative">

                        <!-- Icône -->
                        <div class="w-14 h-14 sm:w-16 sm:h-16
                                    rounded-2xl
                                    bg-primary/10
                                    dark:bg-primary/20
                                    text-primary
                                    flex items-center justify-center
                                    mb-6
                                    group-hover:bg-primary
                                    group-hover:text-white
                                    transition duration-300 gp-flex-safe">

                            <svg
                                class="w-7 h-7 sm:w-8 sm:h-8"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.7"
                                aria-hidden="true"
                            >

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="{{ $feature['icon'] }}"/>

                            </svg>

                        </div>

                        <!-- Titre -->
                        <h2 class="text-xl sm:text-2xl font-bold
                                   text-slate-900 dark:text-white
                                   mb-3 tracking-tight">

                            {{ $feature['title'] }}

                        </h2>

                        <!-- Description -->
                        <p class="text-sm sm:text-base
                                  text-gray-500 dark:text-gray-400
                                  leading-relaxed">

                            {{ $feature['description'] }}

                        </p>

                    </div>

                    <!-- Accent inférieur -->
                    <div class="absolute bottom-0 left-0 right-0
                                h-1 bg-primary
                                scale-x-0 origin-left
                                group-hover:scale-x-100
                                motion-safe:transition-transform
                                duration-300">
                    </div>

                </article>

            @endforeach

        </section>

    </div>

</div>

@endsection