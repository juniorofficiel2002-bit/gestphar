@extends('layouts.auth-gestphar')

@section('title', app()->getLocale() === 'en'
    ? 'Register'
    : 'Inscription')

@section('content')

    @php

        $fr = app()->getLocale() !== 'en';

        $tr = fn ($french, $english) =>
            $fr ? $french : $english;

    @endphp

    <span class="gp-auth-eyebrow">

        {{ $tr('Mon espace', 'My account') }}

    </span>

    <h1 class="gp-auth-title">

        {{ $tr(
            'Créer un compte',
            'Create an account'
        ) }}

    </h1>

    <p class="gp-auth-subtitle">

        {{ $tr(
            'Rejoignez GESTPHAR et accédez à votre espace personnel.',
            'Join GESTPHAR and access your personal account.'
        ) }}

    </p>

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

    <form method="POST"
          action="{{ route('register.store') }}"
          data-gp-auth-form>

        @csrf

        {{-- NOM COMPLET --}}

        <div class="gp-field">

            <label for="name"
                   class="gp-label">

                {{ $tr(
                    'Nom complet',
                    'Full name'
                ) }}

            </label>

            <input type="text"
                   name="name"
                   id="name"
                   value="{{ old('name') }}"
                   class="gp-input @error('name') invalid @enderror"
                   placeholder="{{ $tr(
                       'Votre nom complet',
                       'Your full name'
                   ) }}"
                   autocomplete="name"
                   maxlength="255"
                   required
                   autofocus>

        </div>

        {{-- EMAIL --}}

        <div class="gp-field">

            <label for="email"
                   class="gp-label">

                {{ $tr(
                    'Adresse e-mail',
                    'Email address'
                ) }}

            </label>

            <input type="email"
                   name="email"
                   id="email"
                   value="{{ old('email') }}"
                   class="gp-input @error('email') invalid @enderror"
                   placeholder="exemple@email.com"
                   autocomplete="email"
                   maxlength="255"
                   required>

        </div>

        {{-- MOT DE PASSE --}}

        <div class="gp-field">

            <label for="password"
                   class="gp-label">

                {{ $tr(
                    'Mot de passe',
                    'Password'
                ) }}

            </label>

            <div class="gp-input-wrapper">

                <input type="password"
                       name="password"
                       id="password"
                       class="gp-input has-toggle @error('password') invalid @enderror"
                       autocomplete="new-password"
                       required>

                <button type="button"
                        class="gp-password-toggle"
                        data-gp-password-toggle="password"
                        data-show-label="{{ $tr('Afficher', 'Show') }}"
                        data-hide-label="{{ $tr('Masquer', 'Hide') }}"
                        aria-controls="password"
                        aria-pressed="false">

                    {{ $tr('Afficher', 'Show') }}

                </button>

            </div>

        </div>

        {{-- CONFIRMATION --}}

        <div class="gp-field">

            <label for="password_confirmation"
                   class="gp-label">

                {{ $tr(
                    'Confirmer le mot de passe',
                    'Confirm password'
                ) }}

            </label>

            <div class="gp-input-wrapper">

                <input type="password"
                       name="password_confirmation"
                       id="password_confirmation"
                       class="gp-input has-toggle"
                       autocomplete="new-password"
                       required>

                <button type="button"
                        class="gp-password-toggle"
                        data-gp-password-toggle="password_confirmation"
                        data-show-label="{{ $tr('Afficher', 'Show') }}"
                        data-hide-label="{{ $tr('Masquer', 'Hide') }}"
                        aria-controls="password_confirmation"
                        aria-pressed="false">

                    {{ $tr('Afficher', 'Show') }}

                </button>

            </div>

        </div>

        {{-- INSCRIPTION --}}


@include('components.gp-legal-acceptance', [
    'context' => 'registration',
])
<button type="submit"
                class="gp-button gp-button-primary"
                data-gp-submit
                data-test="register-button"
                data-loading-label="{{ $tr(
                    'Création du compte...',
                    'Creating account...'
                ) }}">

            <span class="gp-spinner"
                  aria-hidden="true"></span>

            <span data-gp-submit-label>

                {{ $tr(
                    'Créer mon compte',
                    'Create my account'
                ) }}

            </span>

        </button>

    </form>

    <div class="gp-separator">

        {{ $tr(
            'Vous avez déjà un compte ?',
            'Already have an account?'
        ) }}

    </div>

    <a href="{{ route('login') }}"
       class="gp-button gp-button-secondary">

        {{ $tr(
            'Se connecter',
            'Sign in'
        ) }}

    </a>

    <div style="margin-top: 20px; text-align: center;">

        <a href="{{ route('home') }}"
           style="font-size: 13px;">

            {{ $tr(
                'Continuer en tant que visiteur',
                'Continue as a guest'
            ) }}

        </a>

    </div>

@endsection