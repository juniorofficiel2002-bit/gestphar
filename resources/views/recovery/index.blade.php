@extends('layouts.app')

@section('title', app()->getLocale() === 'en'
    ? 'Recover my purchases'
    : 'Récupérer mes achats')

@section('content')

@php
    $isFrench = app()->getLocale() !== 'en';
@endphp

<div class="max-w-xl mx-auto px-4 sm:px-6 py-10 sm:py-20">

    <a href="{{ route('home') }}"
       class="inline-flex items-center gap-2 mb-6 text-sm font-semibold
              text-gray-500 dark:text-gray-400 hover:text-primary transition">

        <svg class="w-4 h-4" fill="none" stroke="currentColor"
             viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 12H5m7 7-7-7 7-7"/>
        </svg>

        {{ $isFrench ? 'Retour à l’accueil' : 'Back to homepage' }}

    </a>

    <section class="bg-white dark:bg-gray-800 rounded-3xl
                    border border-slate-200 dark:border-gray-700
                    shadow-xl overflow-hidden">

        <div class="h-1.5 bg-gradient-to-r
                    from-emerald-400 via-primary to-teal-500">
        </div>

        <div class="p-6 sm:p-10">

            <div class="text-center mb-8">

                <img src="{{ asset('images/logo.png') }}"
                     alt="GESTPHAR"
                     class="w-16 h-16 object-contain mx-auto mb-5">

                <div class="w-16 h-16 rounded-2xl bg-primary/10
                            text-primary flex items-center justify-center
                            mx-auto mb-5">

                    <svg class="w-8 h-8" fill="none"
                         stroke="currentColor" viewBox="0 0 24 24"
                         stroke-width="1.7" aria-hidden="true">

                        <rect x="3" y="5" width="18" height="14" rx="3"/>
                        <path d="m3 7 9 6 9-6"/>

                    </svg>

                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold
                           text-slate-900 dark:text-white mb-4">

                    {{ $isFrench
                        ? 'Récupérer mes achats'
                        : 'Recover my purchases' }}

                </h1>

                <p class="text-sm leading-relaxed text-gray-500
                          dark:text-gray-400">

                    {{ $isFrench
                        ? 'Saisissez l’adresse e-mail utilisée lors de votre achat pour retrouver vos commandes, licences et téléchargements.'
                        : 'Enter the email address used during your purchase to recover your orders, licenses and downloads.' }}

                </p>

            </div>

            @if(session('success'))

                <div role="status"
                     class="mb-6 p-4 rounded-xl bg-emerald-50
                            dark:bg-emerald-900/20 border border-emerald-200
                            dark:border-emerald-800 text-sm
                            text-emerald-700 dark:text-emerald-400">

                    {{ session('success') }}

                </div>

            @endif

            @if($errors->any())

                <div role="alert"
                     class="mb-6 p-4 rounded-xl bg-red-50
                            dark:bg-red-900/20 border border-red-200
                            dark:border-red-800 text-sm
                            text-red-700 dark:text-red-400">

                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach

                </div>

            @endif

            <form method="POST"
                  action="{{ route('recovery.send') }}"
                  class="space-y-5">

                @csrf

                <div>

                    <label for="email"
                           class="block text-sm font-semibold
                                  text-gray-700 dark:text-gray-300 mb-2">

                        {{ $isFrench
                            ? 'Adresse e-mail utilisée lors de l’achat'
                            : 'Email address used during purchase' }}

                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', auth()->user()?->email ?? '') }}"
                           required
                           maxlength="255"
                           autocomplete="email"
                           placeholder="{{ __('messages.checkout_email_placeholder') }}"
                           class="w-full px-4 py-3.5 rounded-xl
                                  bg-slate-50 dark:bg-gray-900
                                  border border-slate-200 dark:border-gray-600
                                  text-slate-900 dark:text-white
                                  focus:border-primary focus:ring-2
                                  focus:ring-primary/20 outline-none">

                </div>

                <button type="submit"
                        class="w-full bg-primary text-white px-6 py-4
                               rounded-xl font-bold hover:bg-secondary
                               shadow-lg shadow-primary/20 transition">

                    {{ $isFrench
                        ? 'Recevoir mon lien sécurisé'
                        : 'Send my secure link' }}

                </button>

            </form>

            <div class="mt-6 p-4 rounded-xl bg-slate-50
                        dark:bg-gray-900/60 border border-slate-100
                        dark:border-gray-700">

                <div class="flex items-start gap-3">

                    <svg class="w-5 h-5 shrink-0 text-primary"
                         fill="none" stroke="currentColor"
                         viewBox="0 0 24 24" stroke-width="1.8"
                         aria-hidden="true">

                        <rect x="5" y="10" width="14" height="11" rx="2"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                    </svg>

                    <p class="text-xs leading-relaxed
                              text-gray-500 dark:text-gray-400">

                        {{ $isFrench
                            ? 'Votre lien personnel sera valable pendant 15 minutes et utilisable une seule fois. Aucun nouveau paiement n’est nécessaire pour récupérer vos achats.'
                            : 'Your personal link will be valid for 15 minutes and can only be used once. No additional payment is required to recover your purchases.' }}

                    </p>

                </div>

            </div>

            <div class="mt-8 pt-6 border-t border-slate-100
                        dark:border-gray-700 text-center">

                @auth

                    <a href="{{ route('dashboard') }}"
                       class="text-sm font-bold text-primary hover:underline">

                        {{ __('messages.dashboard') }}

                    </a>

                @else

                    <a href="{{ route('login') }}"
                       class="text-sm font-bold text-primary hover:underline">

                        {{ __('messages.login') }}

                    </a>

                @endauth

            </div>

        </div>

    </section>

</div>

@endsection