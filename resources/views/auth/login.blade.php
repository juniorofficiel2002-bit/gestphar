@extends('layouts.auth-gestphar')

@section('title', app()->getLocale() === 'en'
    ? 'Sign in'
    : 'Connexion')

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

        {{ $tr('Bon retour !', 'Welcome back!') }}

    </h1>

    <p class="gp-auth-subtitle">

        {{ $tr(
            'Connectez-vous à votre compte GESTPHAR.',
            'Sign in to your GESTPHAR account.'
        ) }}

    </p>

    @if(session('status'))

        <div class="gp-alert gp-alert-success"
             role="status">

            {{ session('status') }}

        </div>

    @endif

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
          action="{{ route('login.store') }}"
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

                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email') }}"
                       class="gp-input has-icon @error('email') invalid @enderror"
                       placeholder="exemple@email.com"
                       autocomplete="email"
                       maxlength="255"
                       required
                       autofocus
                       @error('email')
                           aria-invalid="true"
                       @enderror>

            </div>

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

                <input type="password"
                       name="password"
                       id="password"
                       class="gp-input has-icon has-toggle @error('password') invalid @enderror"
                       placeholder="••••••••"
                       autocomplete="current-password"
                       required
                       @error('password')
                           aria-invalid="true"
                       @enderror>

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

        {{-- OPTIONS --}}

        <div class="gp-form-options">

            <label class="gp-checkbox">

                <input type="checkbox"
                       name="remember"
                       value="1"
                       @checked(old('remember'))>

                {{ $tr(
                    'Se souvenir de moi',
                    'Remember me'
                ) }}

            </label>

            @if(Route::has('password.request'))

                <a href="{{ route('password.request') }}">

                    {{ $tr(
                        'Mot de passe oublié ?',
                        'Forgot password?'
                    ) }}

                </a>

            @endif

        </div>

        {{-- CONNEXION --}}

        <button type="submit"
                class="gp-button gp-button-primary"
                data-gp-submit
                data-test="login-button"
                data-loading-label="{{ $tr(
                    'Connexion en cours...',
                    'Signing in...'
                ) }}">

            <span class="gp-spinner"
                  aria-hidden="true"></span>

            <span data-gp-submit-label>

                {{ $tr(
                    'Se connecter',
                    'Sign in'
                ) }}

            </span>

        </button>

    </form>

    {{-- INSCRIPTION --}}

    @if(Route::has('register'))

        <div class="gp-separator">

            {{ $tr(
                'Nouveau sur GESTPHAR ?',
                'New to GESTPHAR?'
            ) }}

        </div>

        <a href="{{ route('register') }}"
           class="gp-button gp-button-secondary">

            {{ $tr(
                'Créer un compte',
                'Create an account'
            ) }}

        </a>

    @endif

    {{-- VISITEUR --}}

    <div style="margin-top: 20px; text-align: center;">

        <a href="{{ route('home') }}"
           style="font-size: 13px;">

            {{ $tr(
                'Continuer en tant que visiteur',
                'Continue as a guest'
            ) }}

        </a>

    </div>



{{-- /GB11_F1_G4_RECOVERY_SHORTCUT --}}

@endsection
