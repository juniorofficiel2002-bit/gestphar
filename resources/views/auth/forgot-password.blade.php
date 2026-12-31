@extends('layouts.auth-gestphar')

@section('title', app()->getLocale() === 'en'
    ? 'Forgot password'
    : 'Mot de passe oublié')

@section('content')

    @php

        $fr = app()->getLocale() !== 'en';

        $tr = fn ($french, $english) =>
            $fr ? $french : $english;

    @endphp

    {{-- TITRE --}}

    <span class="gp-auth-eyebrow">

        {{ $tr(
            'Récupération du compte',
            'Account recovery'
        ) }}

    </span>

    <h1 class="gp-auth-title">

        {{ $tr(
            'Mot de passe oublié ?',
            'Forgot your password?'
        ) }}

    </h1>

    <p class="gp-auth-subtitle">

        {{ $tr(
            config('gestphar-mail.enabled', false) ? 'Saisissez votre adresse e-mail pour recevoir un lien de réinitialisation de votre mot de passe.' : 'Saisissez votre adresse e-mail pour transmettre une demande à notre administration.',
            config('gestphar-mail.enabled', false) ? 'Enter your email address to receive a password reset link.' : 'Enter your email address to request assistance from our team.'
        ) }}

    </p>

    {{-- CONFIRMATION --}}

    @if(session('status'))

        <div class="gp-alert gp-alert-success"
             role="status">

            {{ session('status') }}

        </div>

    @endif

    {{-- ERREURS --}}

    @if($errors->any())

        <div class="gp-alert gp-alert-error"
             role="alert">

            <ul>

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- FORMULAIRE --}}

    @if(config('gestphar-mail.enabled', false) === true)

<form method="POST"
          action="{{ route('password.email') }}"
          data-gp-auth-form>

        @csrf

        {{-- ADRESSE EMAIL --}}

        <div class="gp-field">

            <label for="email"
                   class="gp-label">

                {{ $tr(
                    'Adresse e-mail',
                    'Email address'
                ) }}

            </label>

            <div class="gp-input-wrapper">

                <svg class="gp-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     aria-hidden="true">

                    <rect x="3"
                          y="5"
                          width="18"
                          height="14"
                          rx="2"/>

                    <path d="m3 7 9 6 9-6"/>

                </svg>

                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ session('status') ? '' : old('email') }}"
                    class="gp-input has-icon @error('email') invalid @enderror"
                    placeholder="exemple@email.com"
                    autocomplete="email"
                    maxlength="255"
                    required
                    autofocus
                    @error('email')
                        aria-invalid="true"
                    @enderror
                >

            </div>

        </div>

        {{-- ENVOYER LE LIEN --}}

        <button
            type="submit"
            class="gp-button gp-button-primary"
            data-gp-submit
            data-test="email-password-reset-link-button"
            data-loading-label="{{ $tr(
                'Envoi en cours...',
                'Sending...'
            ) }}"
        >

            <span class="gp-spinner"
                  aria-hidden="true"></span>

            <span data-gp-submit-label>

                {{ $tr(
                    config('gestphar-mail.enabled', false) ? 'Envoyer le lien' : 'Envoyer la demande',
                    config('gestphar-mail.enabled', false) ? 'Send reset link' : 'Send request'
                ) }}

            </span>

        </button>

    </form>

@else

    <x-mail-unavailable />

    <div class="mt-6 text-center">

        <a href="{{ route('login') }}"
           class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700">

            {{ app()->getLocale() === 'en'
                ? 'Back to sign in'
                : 'Retour à la connexion' }}

        </a>

    </div>

@endif

    {{-- RETOUR A LA CONNEXION --}}

    <div class="gp-separator">

        {{ $tr(
            'Vous vous souvenez de votre mot de passe ?',
            'Remember your password?'
        ) }}

    </div>

    <a href="{{ route('login') }}"
       class="gp-button gp-button-secondary"
       data-gp-transition>

        {{ $tr(
            'Retour à la connexion',
            'Back to sign in'
        ) }}

    </a>

    {{-- VISITEUR --}}

    <div style="margin-top: 20px; text-align: center;">

        <a href="{{ route('home') }}"
           style="font-size: 13px;"
           data-gp-transition>

            {{ $tr(
                'Continuer en tant que visiteur',
                'Continue as a guest'
            ) }}

        </a>

    </div>

@endsection
