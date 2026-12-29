@php
    $fr = app()->getLocale() !== 'en';
@endphp

<div
    id="gestphar-transition"
    class="gp-transition"
    data-login-success="{{ request()->routeIs('home') && auth('web')->check() && !auth('web')->user()?->reduce_animations && session('gp_login_animation') ? '1' : '0' }}"
    aria-hidden="true"
>

    <div
        class="gp-transition-content"
        role="status"
        aria-live="polite"
    >

        {{-- LOGO --}}

        <div class="gp-transition-logo">

            <img
                src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
                alt=""
                width="96"
                height="96"
                decoding="async"
            >

        </div>

        {{-- NOM --}}

        <div class="gp-transition-name">

            GESTPHAR

        </div>

        {{-- CHARGEMENT --}}

        <div class="gp-transition-subtitle">

            {{ $fr
                ? 'Chargement en cours...'
                : 'Loading...' }}

        </div>

        {{-- ANIMATION --}}

        <div
            class="gp-transition-progress"
            aria-hidden="true"
        >

            <span></span>

        </div>

    </div>

</div>