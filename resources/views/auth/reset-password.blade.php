@extends('layouts.auth-gestphar')

@section('title', app()->getLocale() === 'en'
    ? 'Reset password'
    : 'Réinitialisation du mot de passe')

@section('content')

    @php

        $fr = app()->getLocale() !== 'en';

        $tr = fn ($french, $english) =>
            $fr ? $french : $english;

    @endphp

    {{-- TITRE --}}

    <span class="gp-auth-eyebrow">

        {{ $tr(
            'Sécurité du compte',
            'Account security'
        ) }}

    </span>

    <h1 class="gp-auth-title">

        {{ $tr(
            'Nouveau mot de passe',
            'New password'
        ) }}

    </h1>

    <p class="gp-auth-subtitle">

        {{ $tr(
            'Choisissez un nouveau mot de passe pour accéder à votre compte GESTPHAR.',
            'Choose a new password to access your GESTPHAR account.'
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

    <form method="POST"
          action="{{ route('password.update') }}"
          data-gp-auth-form>

        @csrf

        {{-- JETON DE REINITIALISATION --}}

        <input type="hidden"
               name="token"
               value="{{ request()->route('token') }}">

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
                    value="{{ old('email', request()->query('email')) }}"
                    class="gp-input has-icon @error('email') invalid @enderror"
                    autocomplete="email"
                    maxlength="255"
                    required
                >

            </div>

        </div>

        {{-- NOUVEAU MOT DE PASSE --}}

        <div class="gp-field">

            <label for="password"
                   class="gp-label">

                {{ $tr(
                    'Nouveau mot de passe',
                    'New password'
                ) }}

            </label>

            <div class="gp-input-wrapper">

                <svg class="gp-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     aria-hidden="true">

                    <rect x="5"
                          y="10"
                          width="14"
                          height="11"
                          rx="2"/>

                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                </svg>

                <input
                    type="password"
                    name="password"
                    id="password"
                    class="gp-input has-icon has-toggle @error('password') invalid @enderror"
                    autocomplete="new-password"
                    required
                    autofocus
                >

                <button
                    type="button"
                    class="gp-password-toggle"
                    data-gp-password-toggle="password"
                    data-show-label="{{ $tr('Afficher', 'Show') }}"
                    data-hide-label="{{ $tr('Masquer', 'Hide') }}"
                    aria-controls="password"
                    aria-pressed="false"
                >

                    {{ $tr('Afficher', 'Show') }}

                </button>

            </div>

        </div>

        {{-- CONFIRMATION DU MOT DE PASSE --}}

        <div class="gp-field">

            <label for="password_confirmation"
                   class="gp-label">

                {{ $tr(
                    'Confirmer le mot de passe',
                    'Confirm password'
                ) }}

            </label>

            <div class="gp-input-wrapper">

                <svg class="gp-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     aria-hidden="true">

                    <rect x="5"
                          y="10"
                          width="14"
                          height="11"
                          rx="2"/>

                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                </svg>

                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    class="gp-input has-icon has-toggle"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="gp-password-toggle"
                    data-gp-password-toggle="password_confirmation"
                    data-show-label="{{ $tr('Afficher', 'Show') }}"
                    data-hide-label="{{ $tr('Masquer', 'Hide') }}"
                    aria-controls="password_confirmation"
                    aria-pressed="false"
                >

                    {{ $tr('Afficher', 'Show') }}

                </button>

            </div>

        </div>

        {{-- ENREGISTREMENT --}}

        <button
            type="submit"
            class="gp-button gp-button-primary"
            data-gp-submit
            data-test="reset-password-button"
            data-loading-label="{{ $tr(
                'Enregistrement...',
                'Saving...'
            ) }}"
        >

            <span class="gp-spinner"
                  aria-hidden="true"></span>

            <span data-gp-submit-label>

                {{ $tr(
                    'Réinitialiser le mot de passe',
                    'Reset password'
                ) }}

            </span>

        </button>

    </form>

    {{-- NOUVEAU LIEN --}}

    <div style="margin-top: 20px; text-align: center;">

        <a href="{{ route('password.request') }}"
           style="font-size: 13px;"
           data-gp-transition>

            {{ $tr(
                'Demander un nouveau lien',
                'Request a new link'
            ) }}

        </a>

    </div>

    {{-- RETOUR CONNEXION --}}

    <div class="gp-separator">

        GESTPHAR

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