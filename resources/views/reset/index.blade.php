@extends('layouts.app')

@section('title', __('messages.reset_title'))

@section('content')

@php
    $isFrench = app()->getLocale() !== 'en';
@endphp

<div class="max-w-3xl mx-auto px-3 sm:px-6 py-6 sm:py-12 gp-break-content">

    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl
                border border-gray-100 dark:border-gray-700
                overflow-hidden">

        <div class="bg-primary p-5 sm:p-8 text-center text-white">

            <img src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                 alt="GESTPHAR"
                 class="h-16 w-auto mx-auto mb-4">

            <h1 class="text-2xl font-extrabold mb-2">
                {{ __('messages.reset_title') }}
            </h1>

            <p class="text-sm opacity-90">
                {{ __('messages.reset_subtitle') }}
            </p>

        </div>

        <div class="p-4 sm:p-8">

            @if(session('success'))

                <div role="status"
                     class="bg-green-50 dark:bg-green-900/30
                            border border-green-200 dark:border-green-800
                            text-green-800 dark:text-green-400
                            p-5 rounded-xl mb-6">

                    <h3 class="font-bold mb-2">
                        {{ __('messages.reset_success') }}
                    </h3>

                    <p class="text-sm">
                        {{ session('success') }}
                    </p>

                    @if(session()->has('remaining_resets'))

                        <p class="text-sm font-bold mt-3">
                            {{ $isFrench
                                ? 'Réinitialisations restantes :'
                                : 'Remaining resets:' }}

                            {{ session('remaining_resets') }}
                        </p>

                    @endif

                </div>

            @endif

            @if($errors->any())

                <div role="alert"
                     class="bg-red-50 dark:bg-red-900/30
                            text-red-800 dark:text-red-400
                            p-4 rounded-xl mb-6 text-sm">

                    @foreach($errors->all() as $error)
                        <p class="mb-1">{{ $error }}</p>
                    @endforeach

                </div>

            @endif

            <div class="mb-6 p-5 rounded-xl bg-primary/10
                        border border-primary/20">

                <h3 class="font-bold text-primary mb-2">

                    {{ $isFrench
                        ? 'Vérification de sécurité'
                        : 'Security verification' }}

                </h3>

                <p class="text-sm text-gray-600 dark:text-gray-300
                          leading-relaxed mb-4">

                    {{ $isFrench
                        ? 'Pour protéger votre licence, vous devez être connecté au compte propriétaire de la commande ou avoir vérifié votre achat par e-mail.'
                        : 'To protect your license, you must be signed into the account that owns the order or have verified your purchase by email.' }}

                </p>

                <a href="{{ route('recovery.index') }}"
                   class="inline-flex text-sm font-bold
                          text-primary hover:underline">

                    {{ $isFrench
                        ? 'Récupérer et vérifier mes achats'
                        : 'Recover and verify my purchases' }}

                </a>

            </div>

            <form method="POST"
                  action="{{ route('reset.process') }}"
                  class="space-y-5">

                @csrf

                <div>

                    <label for="code"
                           class="block text-sm font-semibold
                                  text-gray-700 dark:text-gray-300 mb-2">

                        {{ __('messages.reset_code') }}

                    </label>

                    <input type="password"
                           id="code"
                           name="code"
                           required
                           maxlength="100"
                           autocomplete="off"
                           spellcheck="false"
                           placeholder="GEST-XXXXXXXXXX"
                           class="w-full px-4 py-3 rounded-xl
                                  bg-white dark:bg-gray-900
                                  border border-gray-200 dark:border-gray-600
                                  focus:ring-2 focus:ring-primary
                                  outline-none dark:text-white">

                </div>

                <div>

                    <label for="email"
                           class="block text-sm font-semibold
                                  text-gray-700 dark:text-gray-300 mb-2">

                        {{ __('messages.reset_email') }}

                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           required
                           maxlength="255"
                           autocomplete="email"
                           value="{{ old('email', auth()->user()?->email ?? '') }}"
                           placeholder="{{ __('messages.reset_email_placeholder') }}"
                           class="w-full px-4 py-3 rounded-xl
                                  bg-white dark:bg-gray-900
                                  border border-gray-200 dark:border-gray-600
                                  focus:ring-2 focus:ring-primary
                                  outline-none dark:text-white">

                </div>

                <button type="submit"
                        class="w-full bg-primary text-white
                               py-4 rounded-xl font-bold
                               hover:bg-secondary transition">

                    {{ __('messages.reset_btn') }}

                </button>

            </form>

            <div class="mt-6 bg-blue-50 dark:bg-blue-900/30
                        text-blue-800 dark:text-blue-300
                        p-4 rounded-xl text-xs leading-relaxed">

                {{ $isFrench
                    ? 'Les réinitialisations sont soumises à la limite autorisée pour votre licence et à un délai de 24 heures entre deux opérations client. Aucun nouvel achat n’est nécessaire pour un changement de station autorisé.'
                    : 'Resets are subject to your license reset limit and a 24-hour waiting period between customer resets. No additional purchase is required for an authorized workstation transfer.' }}

            </div>

        </div>

    </div>

</div>

@endsection