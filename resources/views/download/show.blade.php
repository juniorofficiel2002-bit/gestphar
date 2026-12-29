@extends('layouts.app')

@section('title', app()->getLocale() === 'en'
    ? 'My downloads'
    : 'Mes téléchargements')

@section('content')

@php
    $fr = app()->getLocale() !== 'en';

    $supportEmail = \App\Models\Setting::get(
        'support_email',
        'support@gestphar.com'
    );
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-16 gp-wide-shell">

    {{-- En-tête --}}

    <section class="relative overflow-hidden rounded-3xl
                    bg-white dark:bg-gray-800
                    border border-gray-100 dark:border-gray-700
                    shadow-sm p-6 sm:p-10 mb-8">

        <div class="absolute top-0 right-0 w-72 h-72
                    bg-primary/10 rounded-full blur-3xl
                    pointer-events-none"></div>

        <div class="relative flex flex-col sm:flex-row
                    items-start sm:items-center gap-6 gp-flex-safe">

            <img src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                 alt="GESTPHAR"
                 class="w-20 h-20 object-contain">

            <div class="flex-1 gp-flex-safe">

                <span class="inline-block px-3 py-1 mb-3
                             rounded-full bg-primary/10
                             text-primary text-xs font-bold">

                    {{ $fr ? 'Achat confirmé' : 'Purchase confirmed' }}

                </span>

                <h1 class="text-3xl sm:text-4xl font-extrabold
                           text-gray-900 dark:text-white">

                    {{ $fr
                        ? 'Mes téléchargements'
                        : 'My downloads' }}

                </h1>

                <p class="mt-3 text-sm sm:text-base
                          text-gray-500 dark:text-gray-400">

                    {{ $fr
                        ? 'Téléchargez les versions officielles de GESTPHAR disponibles pour votre achat.'
                        : 'Download official GESTPHAR versions available for your purchase.' }}

                </p>

            </div>

        </div>

    </section>

    {{-- Informations de commande --}}

    <section class="grid sm:grid-cols-3 gap-4 mb-8 gp-break-content">

        <div class="bg-white dark:bg-gray-800 rounded-2xl
                    border border-gray-100 dark:border-gray-700 p-5">

            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">

                {{ $fr ? 'Référence de commande' : 'Order reference' }}

            </p>

            <p class="font-bold text-gray-900 dark:text-white break-all">

                {{ $order->reference }}

            </p>

        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl
                    border border-gray-100 dark:border-gray-700 p-5">

            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">

                {{ $fr ? 'Statut de la licence' : 'License status' }}

            </p>

            <p class="font-bold text-primary">

                {{ $fr ? 'Autorisée' : 'Authorized' }}

            </p>

        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl
                    border border-gray-100 dark:border-gray-700 p-5">

            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">

                {{ $fr ? 'Versions disponibles' : 'Available versions' }}

            </p>

            <p class="text-2xl font-extrabold text-primary">

                {{ $releases->count() }}

            </p>

        </div>

    </section>

    {{-- Informations de sécurité --}}

    <div class="rounded-2xl bg-blue-50 dark:bg-blue-900/20
                border border-blue-100 dark:border-blue-800
                p-5 mb-8">

        <h2 class="font-bold text-blue-800 dark:text-blue-300 mb-2">

            {{ $fr ? 'Téléchargement sécurisé' : 'Secure download' }}

        </h2>

        <p class="text-sm text-blue-700 dark:text-blue-400">

            {{ $fr
                ? 'Les liens de téléchargement sont privés et valables pendant 10 minutes au maximum. Actualisez cette page si votre lien a expiré. Ne partagez pas vos liens personnels.'
                : 'Download links are private and valid for up to 10 minutes. Refresh this page if your link has expired. Do not share your personal links.' }}

        </p>

    </div>

    {{-- Versions disponibles --}}

    <h2 class="text-2xl font-extrabold text-gray-900
               dark:text-white mb-6">

        {{ $fr ? 'Versions de GESTPHAR' : 'GESTPHAR versions' }}

    </h2>

    <div class="space-y-5 mb-10">

        @forelse($releases as $release)

            @php
                $downloadUrl = $downloadUrls[$release->id] ?? '#';

                $canDownload = $downloadUrl !== '#'
                    && filled($downloadUrl);
            @endphp

            <article class="bg-white dark:bg-gray-800
                            border border-gray-100 dark:border-gray-700
                            rounded-3xl p-6 sm:p-8 shadow-sm">

                <div class="flex flex-wrap items-center
                            justify-between gap-4 mb-5 gp-flex-safe">

                    <div>

                        <div class="flex flex-wrap items-center gap-2 mb-3 gp-flex-safe">

                            <span class="px-3 py-1 rounded-full
                                         bg-primary/10 text-primary
                                         text-xs font-bold">

                                Version {{ $release->version }}

                            </span>

                            <span class="px-3 py-1 rounded-full
                                         bg-gray-100 dark:bg-gray-700
                                         text-gray-600 dark:text-gray-300
                                         text-xs font-semibold">

                                Windows — EXE

                            </span>

                            @if($loop->first)

                                <span class="px-3 py-1 rounded-full
                                             bg-blue-100 dark:bg-blue-900/30
                                             text-blue-700 dark:text-blue-300
                                             text-xs font-bold">

                                    {{ $fr
                                        ? 'Publication récente'
                                        : 'Recent release' }}

                                </span>

                            @endif

                        </div>

                        <h3 class="text-xl font-bold text-gray-900
                                   dark:text-white">

                            {{ $release->title }}

                        </h3>

                    </div>

                </div>

                <div class="grid sm:grid-cols-3 gap-3 mb-5 gp-break-content">

                    <div class="bg-slate-50 dark:bg-gray-900/50
                                rounded-xl p-4">

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mb-2">

                            {{ $fr ? 'Taille du fichier' : 'File size' }}

                        </p>

                        <p class="font-semibold dark:text-white">

                            @if($release->file_size_mb !== null)

                                {{ number_format(
                                    (float) $release->file_size_mb,
                                    2
                                ) }}

                                {{ $fr ? 'Mo' : 'MB' }}

                            @else

                                {{ $fr ? 'Non renseignée' : 'Not specified' }}

                            @endif

                        </p>

                    </div>

                    <div class="bg-slate-50 dark:bg-gray-900/50
                                rounded-xl p-4">

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mb-2">

                            {{ $fr ? 'Publication' : 'Published' }}

                        </p>

                        <p class="font-semibold dark:text-white">

                            {{ ($release->published_at
                                ?? $release->created_at)?->format('d/m/Y') }}

                        </p>

                    </div>

                    <div class="bg-slate-50 dark:bg-gray-900/50
                                rounded-xl p-4">

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mb-2">

                            {{ $fr ? 'Disponible jusqu’au' : 'Available until' }}

                        </p>

                        <p class="font-semibold dark:text-white">

                            {{ $release->available_until
                                ? $release->available_until->format('d/m/Y H:i')
                                : ($fr ? 'Sans date limite' : 'No expiration date') }}

                        </p>

                    </div>

                </div>

                @if(filled($release->changelog))

                    <div class="mb-6">

                        <h4 class="font-bold text-gray-900
                                   dark:text-white mb-3">

                            {{ $fr
                                ? 'Nouveautés et améliorations'
                                : 'New features and improvements' }}

                        </h4>

                        <div class="text-sm text-gray-600
                                    dark:text-gray-300 leading-relaxed
                                    whitespace-pre-line break-words">

                            {{ $release->changelog }}

                        </div>

                    </div>

                @endif

                @if($canDownload)

                    <a href="{{ $downloadUrl }}"
                       rel="noreferrer noopener"
                       referrerpolicy="no-referrer"
                       class="inline-flex items-center justify-center
                              gap-3 w-full sm:w-auto
                              bg-primary hover:bg-secondary
                              text-white font-bold px-7 py-4
                              rounded-xl transition shadow-lg
                              shadow-primary/20">

                        <svg class="w-5 h-5"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             viewBox="0 0 24 24"
                             aria-hidden="true">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>

                        </svg>

                        {{ $fr
                            ? 'Télécharger GESTPHAR'
                            : 'Download GESTPHAR' }}

                    </a>

                @else

                    <div class="rounded-xl bg-amber-50
                                dark:bg-amber-900/20
                                text-amber-700 dark:text-amber-400
                                p-4 text-sm">

                        {{ $fr
                            ? 'Le fichier est temporairement indisponible. Actualisez la page ou contactez le support.'
                            : 'The file is temporarily unavailable. Refresh the page or contact support.' }}

                    </div>

                @endif

            </article>

        @empty

            <div class="bg-white dark:bg-gray-800
                        rounded-3xl border border-gray-100
                        dark:border-gray-700 p-12 text-center">

                <h3 class="text-xl font-bold text-gray-900
                           dark:text-white mb-3">

                    {{ $fr
                        ? 'Aucune version disponible'
                        : 'No versions available' }}

                </h3>

                <p class="text-sm text-gray-500 dark:text-gray-400">

                    {{ $fr
                        ? 'Aucun installateur n’est actuellement disponible. Veuillez contacter le support.'
                        : 'No installer is currently available. Please contact support.' }}

                </p>

            </div>

        @endforelse

    </div>

    {{-- Services associés --}}

    <section class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8 gp-break-content">

        <a href="{{ route('checkout.success', $order->reference) }}"
           class="bg-white dark:bg-gray-800 p-6 rounded-2xl
                  border border-gray-100 dark:border-gray-700
                  hover:border-primary transition">

            <h3 class="font-bold text-primary mb-2">

                {{ $fr ? 'Ma licence' : 'My license' }}

            </h3>

            <p class="text-sm text-gray-500 dark:text-gray-400">

                {{ $fr
                    ? 'Consulter votre commande et votre clé de licence.'
                    : 'View your order and license key.' }}

            </p>

        </a>

        <a href="{{ route('checkout.receipt', $order->reference) }}"
           class="bg-white dark:bg-gray-800 p-6 rounded-2xl
                  border border-gray-100 dark:border-gray-700
                  hover:border-primary transition">

            <h3 class="font-bold text-primary mb-2">

                {{ $fr ? 'Mon reçu PDF' : 'My PDF receipt' }}

            </h3>

            <p class="text-sm text-gray-500 dark:text-gray-400">

                {{ $fr
                    ? 'Télécharger votre justificatif d’achat.'
                    : 'Download your proof of purchase.' }}

            </p>

        </a>

        <a href="{{ route('reset.index') }}"
           class="bg-white dark:bg-gray-800 p-6 rounded-2xl
                  border border-gray-100 dark:border-gray-700
                  hover:border-primary transition">

            <h3 class="font-bold text-primary mb-2">

                {{ $fr ? 'Changer de station' : 'Change workstation' }}

            </h3>

            <p class="text-sm text-gray-500 dark:text-gray-400">

                {{ $fr
                    ? 'Réinitialiser votre licence sans nouvel achat.'
                    : 'Reset your license without purchasing again.' }}

            </p>

        </a>

    </section>

    {{-- Assistance --}}

    <section class="rounded-2xl bg-primary/10
                    border border-primary/20 p-6 text-center">

        <h3 class="font-bold text-gray-900 dark:text-white mb-2">

            {{ $fr ? 'Besoin d’assistance ?' : 'Need assistance?' }}

        </h3>

        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">

            {{ $fr
                ? 'Notre équipe peut vous accompagner dans le téléchargement, l’installation et l’activation de GESTPHAR.'
                : 'Our team can assist you with downloading, installing and activating GESTPHAR.' }}

        </p>

        @if(filled($supportEmail))

            <a href="mailto:{{ $supportEmail }}"
               class="font-bold text-primary hover:underline">

                {{ $supportEmail }}

            </a>

        @endif

    </section>

</div>

@endsection