@extends('layouts.app')

@section('title', app()->getLocale() === 'en'
    ? 'Security verification'
    : 'Vérification de sécurité')

@section('content')

@php
    $isFrench = app()->getLocale() !== 'en';
@endphp

<div class="max-w-xl mx-auto px-4 sm:px-6 py-12 sm:py-20">

    <section class="bg-white dark:bg-gray-800 rounded-3xl
                    border border-slate-200 dark:border-gray-700
                    shadow-xl overflow-hidden">

        <div class="h-1.5 bg-primary"></div>

        <div class="p-6 sm:p-10 text-center">

            <img src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                 alt="GESTPHAR"
                 class="w-16 h-16 object-contain mx-auto mb-6">

            <div class="w-20 h-20 rounded-3xl bg-primary/10
                        text-primary flex items-center justify-center
                        mx-auto mb-6 gp-flex-safe">

                <svg class="w-10 h-10" fill="none"
                     stroke="currentColor" viewBox="0 0 24 24"
                     stroke-width="1.7" aria-hidden="true">

                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z
                             M9 12l2 2 4-4"/>

                </svg>

            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold
                       text-slate-900 dark:text-white mb-4">

                {{ $isFrench
                    ? 'Confirmer la récupération'
                    : 'Confirm purchase recovery' }}

            </h1>

            <p class="text-sm leading-relaxed text-gray-500
                      dark:text-gray-400 mb-8">

                {{ $isFrench
                    ? 'Votre lien de récupération est valide. Confirmez votre demande pour accéder aux achats associés à votre adresse e-mail.'
                    : 'Your recovery link is valid. Confirm your request to access purchases associated with your email address.' }}

            </p>

            <form method="POST"
                  action="{{ route('recovery.recover') }}">

                @csrf

                <button type="submit"
                        class="w-full bg-primary text-white px-6 py-4
                               rounded-xl font-bold hover:bg-secondary
                               shadow-lg shadow-primary/20 transition">

                    {{ $isFrench
                        ? 'Accéder à mes achats'
                        : 'Access my purchases' }}

                </button>

            </form>

            <div class="mt-6 p-4 rounded-xl bg-amber-50
                        dark:bg-amber-900/20 border border-amber-200
                        dark:border-amber-800">

                <p class="text-xs leading-relaxed text-amber-700
                          dark:text-amber-400">

                    {{ $isFrench
                        ? 'Cette autorisation est personnelle et temporaire. Évitez de consulter vos licences sur un ordinateur public ou partagé.'
                        : 'This authorization is personal and temporary. Avoid accessing your licenses on a public or shared computer.' }}

                </p>

            </div>

            <a href="{{ route('home') }}"
               class="inline-block mt-8 text-sm font-semibold
                      text-gray-500 dark:text-gray-400 hover:text-primary">

                {{ $isFrench ? 'Annuler' : 'Cancel' }}

            </a>

        </div>

    </section>

</div>

@endsection