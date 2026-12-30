@extends('layouts.app')

@section('title', __('messages.settings'))

@section('content')

@php
    $user = Auth::user();

    $isFrench = app()->getLocale() !== 'en';

    $tr = fn ($fr, $en) => $isFrench ? $fr : $en;

    // ============================================
    // PHOTO DE PROFIL - CLOUDFLARE R2
    // ============================================

    $avatarUrl = null;

    if ($user->profile_photo_path) {

        try {

            $avatarUrl = Storage::disk('public')
                ->url($user->profile_photo_path);

        } catch (\Throwable $e) {

            $avatarUrl = null;
        }
    }

    // ============================================
    // PREFERENCES DU CLIENT
    // ============================================

    $marketingConsent = $user->marketing_consent_at !== null;

    $navigation = [

        [
            'id' => 'profile',
            'label' => __('messages.general'),
            'icon' => 'M4 21v-2a8 8 0 0 1 16 0v2 M12 4a4 4 0 1 0 0 8a4 4 0 1 0 0-8',
        ],

        [
            'id' => 'profile-photo',
            'label' => __('messages.profile_photo'),
            'icon' => 'M3 3h18v18H3z M3 17l6-6 5 5 3-3 4 4',
        ],

        [
            'id' => 'edit-info',
            'label' => __('messages.edit_info'),
            'icon' => 'M15 5l4 4M4 20l4-1L20 7l-4-4L4 15z',
        ],

        [
            'id' => 'preferences',
            'label' => __('messages.appearance_language'),
            'icon' => 'M12 2v2m0 16v2M2 12h2m16 0h2M12 8a4 4 0 1 0 0 8a4 4 0 1 0 0-8',
        ],

        [
            'id' => 'notifications',
            'label' => $tr(
                'Notifications',
                'Notifications'
            ),
            'icon' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
        ],

    ];

    if (!$user->is_admin) {

        $navigation[] = [

            'id' => 'marketing',

            'label' => $tr(
                'Communications commerciales',
                'Marketing communications'
            ),

            'icon' => 'M3 5h18v14H3zM3 7l9 6 9-6',

        ];
    }

    $navigation[] = [

        'id' => 'security',

        'label' => __('messages.change_password'),

        'icon' => 'M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3',

    ];

    // ============================================
    // STYLES COMMUNS
    // ============================================


    // GESTPHAR_REST02_V2

    $allowedSections = array_column($navigation, 'id');

    $requestedSection = request()->query('section', 'profile');

    $activeSection = is_string($requestedSection)
        && in_array($requestedSection, $allowedSections, true)
        ? $requestedSection
        : 'profile';

    $statusSections = [
        'profile-updated' => 'edit-info',
        'preferences-updated' => 'preferences',
        'marketing-updated' => 'marketing',
        'password-updated' => 'security',
        'verification-link-sent' => 'marketing',
    ];

    $status = session('status');

    if (
        is_string($status)
        && isset($statusSections[$status])
        && in_array($statusSections[$status], $allowedSections, true)
    ) {
        if (
            $status !== 'preferences-updated'
            || !in_array($activeSection, ['preferences', 'notifications'], true)
        ) {
            $activeSection = $statusSections[$status];
        }
    }

    if ($errors->getBag('updatePassword')->any()) {
        $activeSection = 'security';
    } elseif ($errors->has('profile_photo')) {
        $activeSection = 'profile-photo';
    } elseif ($errors->hasAny(['name', 'email', 'phone'])) {
        $activeSection = 'edit-info';
    } elseif ($errors->has('marketing_consent') && !$user->is_admin) {
        $activeSection = 'marketing';
    } elseif ($errors->hasAny(['locale', 'theme', 'reduce_animations'])) {
        $activeSection = 'preferences';
    } elseif ($errors->has('notifications_updates')) {
        $activeSection = 'notifications';
    }

    $sectionClass = 'bg-white dark:bg-gray-800 rounded-3xl border border-slate-100 dark:border-gray-700 shadow-sm p-6 sm:p-8 scroll-mt-24';

    $inputClass = 'w-full px-4 py-3.5 bg-slate-50 dark:bg-gray-900 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none text-slate-900 dark:text-white text-sm transition';

    $buttonClass = 'w-full sm:w-auto bg-primary text-white px-6 py-3 rounded-xl font-bold hover:bg-secondary transition text-sm shadow-lg shadow-primary/20';

    $labelClass = 'block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2';

    $successClass = 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800 rounded-xl p-4 mb-6 text-sm font-medium';

@endphp

<div class="max-w-6xl mx-auto px-4 py-8 sm:py-12 lg:py-16 gp-wide-shell">

    {{-- ========================================
         EN-TETE
    ========================================= --}}

    <div class="mb-8">



        <p class="text-xs font-bold uppercase tracking-widest
                  text-primary mb-2">

            GESTPHAR

        </p>

        <h1 class="text-2xl sm:text-3xl lg:text-4xl
                   font-extrabold text-slate-900 dark:text-white">

            {{ __('messages.settings') }}

        </h1>

        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">

            {{ $tr(
                'Gérez votre compte, vos préférences et votre sécurité.',
                'Manage your account, preferences and security.'
            ) }}

        </p>

    </div>

    <div class="flex flex-col gap-6 lg:gap-8 gp-break-content">

        {{-- ====================================
             NAVIGATION LATERALE
        ===================================== --}}

        <aside class="w-full min-w-0">

            <div class="bg-white dark:bg-gray-800 rounded-2xl
                        border border-slate-100 dark:border-gray-700
                        shadow-sm p-3">

                <nav class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 gp-break-content">

                    @foreach($navigation as $item)

                        <a href="{{ route('settings', ['section' => $item['id']]) }}"
                           aria-current="{{ $activeSection === $item['id'] ? 'page' : 'false' }}"
                           class="settings-nav-link flex items-center
                                  gap-3 px-4 py-3 rounded-xl
                                  text-sm font-medium transition
                                  {{ ($activeSection === $item['id'])
                                      ? 'bg-primary/10 text-primary'
                                      : 'text-gray-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700' }}">

                            <svg class="w-5 h-5 shrink-0"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="{{ $item['icon'] }}"/>

                            </svg>

                            {{ $item['label'] }}

                        </a>

                    @endforeach

                </nav>

            </div>

        </aside>

        {{-- ====================================
             CONTENU PRINCIPAL
        ===================================== --}}

        <div class="w-full max-w-5xl mx-auto space-y-6 min-w-0">

            {{-- =================================
                 PROFIL UTILISATEUR
            ================================== --}}

            @if($activeSection === 'profile')
<section id="profile"
                     class="relative overflow-hidden bg-white
                            dark:bg-gray-800 rounded-3xl
                            border border-slate-100 dark:border-gray-700
                            shadow-sm scroll-mt-24">

                <div class="absolute top-0 right-0 w-64 h-64
                            bg-primary/5 rounded-full blur-3xl
                            pointer-events-none">
                </div>

                <div class="relative p-6 sm:p-8">

                    <div class="flex flex-col sm:flex-row
                                items-center sm:items-start gap-6 gp-flex-safe">

                        {{-- AVATAR --}}

                        <div class="w-24 h-24 sm:w-28 sm:h-28
                                    rounded-3xl bg-primary text-white
                                    overflow-hidden shrink-0
                                    flex items-center justify-center
                                    text-3xl font-extrabold
                                    ring-4 ring-primary/10 gp-flex-safe">

                            @if($avatarUrl)

                                <img src="{{ $avatarUrl }}"
                                     alt="{{ __('messages.profile_photo') }}"
                                     referrerpolicy="no-referrer"
                                     class="w-full h-full object-cover">

                            @else
                        <img src="{{ asset('images/gp-person.svg') }}"
                             alt=""
                             class="gp-default-avatar"
                             aria-hidden="true">
@endif

                        </div>

                        <div class="flex-1 min-w-0
                                    text-center sm:text-left gp-flex-safe">

                            <h2 class="text-xl sm:text-2xl font-extrabold
                                       text-slate-900 dark:text-white
                                       break-words">

                                {{ $user->name }}

                            </h2>

                            <p class="text-sm text-gray-500
                                      dark:text-gray-400 mt-1 break-all">

                                {{ $user->email }}

                            </p>
                            <p class="mt-2 text-sm font-semibold text-emerald-700 dark:text-emerald-400">{{ number_format($user->loyaltyPoints()) }} {{ $tr('points de fidélité', 'loyalty points') }}</p>

                            {{-- VERIFICATION EMAIL --}}

                            <div class="mt-3">

                                @if($user->email_verified_at)

                                    <span class="inline-flex items-center
                                                 gap-2 px-3 py-1.5
                                                 rounded-full text-xs
                                                 font-bold bg-emerald-100
                                                 text-emerald-700
                                                 dark:bg-emerald-900/30
                                                 dark:text-emerald-400">

                                        <span class="w-2 h-2 rounded-full
                                                     bg-emerald-500">
                                        </span>

                                        {{ $tr(
                                            'Adresse e-mail vérifiée',
                                            'Email verified'
                                        ) }}

                                    </span>

                                @else

                                    <span class="inline-flex items-center
                                                 gap-2 px-3 py-1.5
                                                 rounded-full text-xs
                                                 font-bold bg-amber-100
                                                 text-amber-700
                                                 dark:bg-amber-900/30
                                                 dark:text-amber-400">

                                        <span class="w-2 h-2 rounded-full
                                                     bg-amber-500">
                                        </span>

                                        {{ $tr(
                                            'Adresse e-mail non vérifiée',
                                            'Email not verified'
                                        ) }}

                                    </span>

                                @endif

                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2
                                        gap-4 mt-6 gp-break-content">

                                <div class="bg-slate-50 dark:bg-gray-900
                                            rounded-xl p-4">

                                    <p class="text-xs text-gray-500
                                              dark:text-gray-400 mb-1">

                                        {{ __('messages.phone') }}

                                    </p>

                                    <p class="text-sm font-semibold
                                              text-slate-900 dark:text-white">

                                        {{ $user->phone
                                            ?? __('messages.not_provided') }}

                                    </p>

                                </div>

                                <div class="bg-slate-50 dark:bg-gray-900
                                            rounded-xl p-4">

                                    <p class="text-xs text-gray-500
                                              dark:text-gray-400 mb-1">

                                        {{ __('messages.language') }}

                                    </p>

                                    <p class="text-sm font-semibold
                                              text-slate-900 dark:text-white">

                                        {{ $user->locale === 'en'
                                            ? 'English'
                                            : 'Français' }}

                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </section>
@endif

            {{-- =================================
                 PHOTO DE PROFIL
            ================================== --}}

            @if($activeSection === 'profile-photo')
<section id="profile-photo"
                     class="{{ $sectionClass }}">
<div class="gp-settings-panel">
<div class="flex items-center gap-3 min-h-12 gp-flex-safe">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center gp-flex-safe">

                        <svg class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <rect x="3" y="3"
                                  width="18" height="18" rx="3"/>

                            <circle cx="8.5" cy="8.5" r="1.5"/>

                            <path d="m21 15-5-5L5 21"/>

                        </svg>

                    </div>

                    <h2 class="text-lg sm:text-xl font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.profile_photo') }}

                    </h2>

                <span class="ml-auto shrink-0 text-primary gp-settings-chevron" aria-hidden="true">&#9662;</span></div>
<div class="pt-6 min-w-0">


                <form method="POST"
                      action="{{ route('user-profile-photo.update') }}"
                      enctype="multipart/form-data"
                      class="space-y-5">

                    @csrf

                    <div class="border-2 border-dashed
                                border-slate-200 dark:border-gray-600
                                rounded-2xl bg-slate-50/50
                                dark:bg-gray-900/50 p-5 sm:p-8
                                text-center">

                        <div class="w-24 h-24 mx-auto mb-5 rounded-2xl
                                    overflow-hidden bg-primary/10
                                    text-primary flex items-center
                                    justify-center gp-flex-safe">

                            <img id="photo-preview"
                                 alt="{{ $tr('Aperçu', 'Preview') }}"
                                 class="hidden w-full h-full object-cover">

                            <svg id="photo-placeholder"
                                 class="w-10 h-10"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.5">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/>

                            </svg>

                        </div>

                        <label for="profile-photo-input"
                               class="block font-semibold text-sm
                                      text-slate-700 dark:text-gray-300
                                      mb-4">

                            {{ __('messages.choose_file') }}

                        </label>

                        <input id="profile-photo-input"
                               type="file"
                               name="profile_photo"
                               accept="image/jpeg,image/png,image/webp"
                               required
                               onchange="previewProfilePhoto(event)"
                               class="block w-full max-w-md mx-auto
                                      text-sm text-gray-500 dark:text-gray-400
                                      file:mr-4 file:py-3 file:px-5
                                      file:rounded-xl file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-primary/10 file:text-primary
                                      hover:file:bg-primary/20
                                      cursor-pointer">

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mt-4">

                            {{ $tr(
                                'Formats JPG, PNG et WEBP. Taille maximale : 2 Mo.',
                                'JPG, PNG and WEBP formats. Maximum size: 2 MB.'
                            ) }}

                        </p>

                        <p id="photo-validation-error"
                           class="hidden text-sm text-red-600 mt-3">
                        </p>

                    </div>

                    @error('profile_photo')

                        <p class="text-sm text-red-600 dark:text-red-400">

                            {{ $message }}

                        </p>

                    @enderror

                    <div class="flex justify-end gp-flex-safe">

                        <button type="submit"
                                class="{{ $buttonClass }}">

                            {{ __('messages.upload') }}

                        </button>

                    </div>

                </form>


</div></div>
</section>
@endif

            {{-- =================================
                 INFORMATIONS PERSONNELLES
            ================================== --}}

            @if($activeSection === 'edit-info')
<section id="edit-info"
                     class="{{ $sectionClass }}">
<div class="gp-settings-panel">
<div class="flex items-center gap-3 min-h-12 gp-flex-safe">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center gp-flex-safe">

                        <svg class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <circle cx="12" cy="8" r="4"/>

                            <path stroke-linecap="round"
                                  d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                        </svg>

                    </div>

                    <h2 class="text-lg sm:text-xl font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.edit_info') }}

                    </h2>

                <span class="ml-auto shrink-0 text-primary gp-settings-chevron" aria-hidden="true">&#9662;</span></div>
<div class="pt-6 min-w-0">


                @if(session('status') === 'profile-updated')

                    <div role="status" class="{{ $successClass }}">

                        {{ __('messages.updated_success') }}

                    </div>

                @endif

                <form method="POST"
                      action="{{ route('user-profile-information.update') }}"
                      class="space-y-5">

                    @csrf

                    @method('PUT')

                    <div>

                        <label for="name"
                               class="{{ $labelClass }}">

                            {{ __('messages.full_name') }}

                        </label>

                        <input id="name"
                               type="text"
                               name="name"
                               value="{{ session('status') === 'profile-updated' ? $user->name : old('name', $user->name) }}"
                               autocomplete="name"
                               maxlength="255"
                               required
                               class="{{ $inputClass }}">

                        @error('name')

                            <p class="text-sm text-red-600 mt-2">

                                {{ $message }}

                            </p>

                        @enderror

                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 gp-break-content">

                        <div>

                            <label for="email"
                                   class="{{ $labelClass }}">

                                {{ __('messages.email') }}

                            </label>

                            <input id="email"
                                   type="email"
                                   name="email"
                                   value="{{ session('status') === 'profile-updated' ? $user->email : old('email', $user->email) }}"
                                   autocomplete="email"
                                   maxlength="255"
                                   required
                                   class="{{ $inputClass }}">

                            @error('email')

                                <p class="text-sm text-red-600 mt-2">

                                    {{ $message }}

                                </p>

                            @enderror

                        </div>

                        <div>

                            <label for="phone"
                                   class="{{ $labelClass }}">

                                {{ __('messages.phone') }}

                            </label>

                            <input id="phone"
                                   type="tel"
                                   name="phone"
                                   value="{{ session('status') === 'profile-updated' ? $user->phone : old('phone', $user->phone) }}"
                                   placeholder="+243..."
                                   autocomplete="tel"
                                   maxlength="20"
                                   class="{{ $inputClass }}">

                            @error('phone')

                                <p class="text-sm text-red-600 mt-2">

                                    {{ $message }}

                                </p>

                            @enderror

                        </div>

                    </div>

                    {{-- CONFIRMATION DU CHANGEMENT D'EMAIL --}}

                    <div id="email-password-container"
                         class="rounded-2xl border border-amber-200
                                dark:border-amber-800 bg-amber-50
                                dark:bg-amber-900/20 p-5
                                {{ strtolower(trim(old('email', $user->email))) !== strtolower(trim($user->email))
                                    || $errors->has('current_password')
                                    ? ''
                                    : 'hidden' }}">

                        <p class="text-sm font-semibold text-amber-700
                                  dark:text-amber-400 mb-3">

                            {{ $tr(
                                'Confirmez votre identité pour modifier votre adresse e-mail.',
                                'Confirm your identity to change your email address.'
                            ) }}

                        </p>

                        <label for="profile-current-password"
                               class="{{ $labelClass }}">

                            {{ __('messages.current_password') }}

                        </label>

                        <div class="relative">

                            <input id="profile-current-password"
                                   type="password"
                                   name="current_password"
                                   autocomplete="current-password"
                                   class="{{ $inputClass }} pr-14">

                            <button type="button"
                                    onclick="togglePassword('profile-current-password', this)"
                                    aria-pressed="false"
                                    aria-label="{{ $tr(
                                        'Afficher ou masquer le mot de passe',
                                        'Show or hide password'
                                    ) }}"
                                    class="absolute right-4 top-1/2
                                           -translate-y-1/2 text-gray-400
                                           hover:text-primary">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7">

                                    <path d="M2 12s3.5-7 10-7
                                             10 7 10 7-3.5 7-10 7
                                             -10-7-10-7Z"/>

                                    <circle cx="12" cy="12" r="3"/>

                                </svg>

                            </button>

                        </div>

                        @error('current_password')

                            <p class="text-sm text-red-600 mt-2">

                                {{ $message }}

                            </p>

                        @enderror

                        <p class="text-xs text-amber-700
                                  dark:text-amber-400 mt-3">

                            {{ $tr(
                                'Le changement d’adresse e-mail réinitialisera sa vérification et votre consentement commercial.',
                                'Changing your email will reset its verification and your marketing consent.'
                            ) }}

                        </p>

                    </div>

                    <div class="flex justify-end pt-2 gp-flex-safe">

                        <button type="submit"
                                class="{{ $buttonClass }}">

                            {{ __('messages.save') }}

                        </button>

                    </div>

                </form>


</div></div>
</section>
@endif

            {{-- =================================
                 LANGUE ET APPARENCE
            ================================== --}}

            @if(in_array($activeSection, ['preferences', 'notifications'], true))
<section id="preferences" data-settings-page="{{ $activeSection }}"
                     class="{{ $sectionClass }}">
<div class="gp-settings-panel">
<div class="flex items-center gap-3 min-h-12 gp-flex-safe">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center gp-flex-safe">

                        <svg class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <circle cx="12" cy="12" r="4"/>

                            <path stroke-linecap="round"
                                  d="M12 2v2m0 16v2M2 12h2m16 0h2
                                     M5 5l2 2m10 10 2 2
                                     M5 19l2-2M17 7l2-2"/>

                        </svg>

                    </div>

                    <h2 class="text-lg sm:text-xl font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.appearance_language') }}

                    </h2>

                <span class="ml-auto shrink-0 text-primary gp-settings-chevron" aria-hidden="true">&#9662;</span></div>
<div class="pt-6 min-w-0">


                @if(session('status') === 'preferences-updated')

                    <div role="status" class="{{ $successClass }}">

                        {{ __('messages.updated_success') }}

                    </div>

                @endif

                <form method="POST"
                      action="{{ route('settings.preferences') }}"
                      class="space-y-6">

                    @csrf
                    <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                        <input type="hidden" name="reduce_animations" value="0">
                        <label class="flex items-center gap-3 cursor-pointer gp-flex-safe">
                            <input type="checkbox" name="reduce_animations" value="1" @checked(old('reduce_animations', $user->reduce_animations))>
                            <span>{{ app()->getLocale() === 'en' ? 'Reduce animations' : 'Réduire les animations' }}</span>
                        </label>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ app()->getLocale() === 'en' ? 'System accessibility preferences are always respected.' : 'Les préférences d’accessibilité du système restent prioritaires.' }}</p>
                    </div>


                    {{-- LANGUE --}}

                    <div>

                        <label for="locale"
                               class="{{ $labelClass }}">

                            {{ __('messages.language') }}

                        </label>

                        <select id="locale"
                                name="locale"
                                class="{{ $inputClass }}">

                            <option value="fr"
                                @selected(old('locale', $user->locale ?? 'fr') === 'fr')>

                                Français

                            </option>

                            <option value="en"
                                @selected(old('locale', $user->locale) === 'en')>

                                English

                            </option>

                        </select>

                        @error('locale')

                            <p class="text-sm text-red-600 mt-2">

                                {{ $message }}

                            </p>

                        @enderror

                    </div>

                    {{-- CHOIX DU THEME --}}

                    <fieldset>

                        <legend class="{{ $labelClass }}">

                            {{ __('messages.theme') }}

                        </legend>

                        <div class="grid grid-cols-2 gap-4 gp-break-content gp-narrow-grid">

                            {{-- MODE CLAIR --}}

                            <label class="cursor-pointer">

                                <input type="radio"
                                       name="theme"
                                       value="light"
                                       class="peer sr-only"
                                       @checked(old('theme', $user->theme) !== 'dark')>

                                <div class="rounded-2xl border-2
                                            border-slate-200
                                            dark:border-gray-600 p-3
                                            peer-checked:border-primary
                                            peer-checked:bg-primary/5
                                            peer-focus-visible:ring-2
                                            peer-focus-visible:ring-primary
                                            transition">

                                    <div class="bg-slate-100 rounded-xl
                                                p-3 h-24 sm:h-32 mb-3">

                                        <div class="bg-white rounded-lg
                                                    h-full shadow-sm p-2">

                                            <div class="w-12 h-2 bg-primary
                                                        rounded mb-3">
                                            </div>

                                            <div class="w-full h-2 bg-slate-200
                                                        rounded mb-2">
                                            </div>

                                            <div class="w-2/3 h-2 bg-slate-200
                                                        rounded">
                                            </div>

                                        </div>

                                    </div>

                                    <div class="flex items-center
                                                justify-center gap-2
                                                text-sm font-semibold
                                                text-gray-700 dark:text-gray-200 gp-flex-safe">

                                        <svg class="w-5 h-5"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="1.7">

                                            <circle cx="12" cy="12" r="4"/>

                                            <path d="M12 2v2m0 16v2
                                                     M2 12h2m16 0h2
                                                     M5 5l2 2m10 10 2 2
                                                     M5 19l2-2M17 7l2-2"/>

                                        </svg>

                                        {{ __('messages.light') }}

                                    </div>

                                </div>

                            </label>

                            {{-- MODE SOMBRE --}}

                            <label class="cursor-pointer">

                                <input type="radio"
                                       name="theme"
                                       value="dark"
                                       class="peer sr-only"
                                       @checked(old('theme', $user->theme) === 'dark')>

                                <div class="rounded-2xl border-2
                                            border-slate-200
                                            dark:border-gray-600 p-3
                                            peer-checked:border-primary
                                            peer-checked:bg-primary/5
                                            peer-focus-visible:ring-2
                                            peer-focus-visible:ring-primary
                                            transition">

                                    <div class="bg-gray-950 rounded-xl
                                                p-3 h-24 sm:h-32 mb-3">

                                        <div class="bg-gray-800 rounded-lg
                                                    h-full p-2">

                                            <div class="w-12 h-2 bg-primary
                                                        rounded mb-3">
                                            </div>

                                            <div class="w-full h-2 bg-gray-600
                                                        rounded mb-2">
                                            </div>

                                            <div class="w-2/3 h-2 bg-gray-600
                                                        rounded">
                                            </div>

                                        </div>

                                    </div>

                                    <div class="flex items-center
                                                justify-center gap-2
                                                text-sm font-semibold
                                                text-gray-700 dark:text-gray-200 gp-flex-safe">

                                        <svg class="w-5 h-5"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="1.7">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  d="M21 13A9 9 0 0 1 11 3
                                                     a9 9 0 1 0 10 10Z"/>

                                        </svg>

                                        {{ __('messages.dark') }}

                                    </div>

                                </div>

                            </label>

                        </div>

                        @error('theme')

                            <p class="text-sm text-red-600 mt-2">

                                {{ $message }}

                            </p>

                        @enderror

                    </fieldset>

                    {{-- =========================
                         NOTIFICATIONS DE MISES A JOUR
                    ========================== --}}

                    <div id="notifications"
                         class="border-t border-slate-200
                                dark:border-gray-700 pt-6
                                scroll-mt-24">

                        <div class="flex items-center gap-3 mb-5 gp-flex-safe">

                            <div class="w-11 h-11 rounded-xl
                                        bg-primary/10 text-primary
                                        flex items-center
                                        justify-center shrink-0 gp-flex-safe">

                                <svg class="w-6 h-6"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M18 8a6 6 0 0 0-12 0
                                             c0 7-3 7-3 9h18
                                             c0-2-3-2-3-9"/>

                                    <path stroke-linecap="round"
                                          d="M10 21h4"/>

                                </svg>

                            </div>

                            <div>

                                <h3 class="text-lg font-bold
                                           text-slate-900 dark:text-white">

                                    Notifications

                                </h3>

                                <p class="text-sm text-gray-500
                                          dark:text-gray-400 mt-1">

                                    {{ $tr(
                                        'Gérez vos préférences de notification.',
                                        'Manage your notification preferences.'
                                    ) }}

                                </p>

                            </div>

                        </div>

                        <div class="rounded-2xl border
                                    border-slate-200 dark:border-gray-600
                                    bg-slate-50/50 dark:bg-gray-900/50
                                    p-5">

                            <input type="hidden"
                                   name="notifications_updates"
                                   value="0">

                            <label for="notifications_updates"
                                   class="flex items-start
                                          justify-between gap-4
                                          cursor-pointer gp-flex-safe">

                                <div class="min-w-0">

                                    <span class="block text-sm font-bold
                                                 text-slate-900 dark:text-white">

                                        {{ $tr(
                                            'Mises à jour du logiciel',
                                            'Software updates'
                                        ) }}

                                    </span>

                                    <span id="notifications_updates_help"
                                          class="block text-sm
                                                 text-gray-500 dark:text-gray-400
                                                 mt-2 leading-relaxed">

                                        {{ $tr(
                                            'Autoriser les notifications concernant les nouvelles versions et les améliorations de GESTPHAR.',
                                            'Allow notifications about new GESTPHAR versions and software improvements.'
                                        ) }}

                                    </span>

                                </div>

                                <div class="relative shrink-0">

                                    <input type="checkbox"
                                           id="notifications_updates"
                                           name="notifications_updates"
                                           value="1"
                                           aria-describedby="notifications_updates_help"
                                           class="peer sr-only"
                                           @checked(
                                               (bool) old(
                                                   'notifications_updates',
                                                   $user->notifications_updates
                                               )
                                           )>

                                    <div class="w-12 h-7 rounded-full
                                                bg-slate-300 dark:bg-gray-700
                                                peer-checked:bg-emerald-600
                                                peer-focus-visible:ring-4
                                                peer-focus-visible:ring-emerald-500/30
                                                transition-colors

                                                after:content-['']
                                                after:absolute
                                                after:top-1
                                                after:left-1
                                                after:w-5
                                                after:h-5
                                                after:bg-white
                                                after:rounded-full
                                                after:shadow-sm
                                                after:transition-transform

                                                peer-checked:after:translate-x-5">

                                    </div>

                                </div>

                            </label>

                            @error('notifications_updates')

                                <p class="mt-3 text-sm text-red-600
                                          dark:text-red-400">

                                    {{ $message }}

                                </p>

                            @enderror

                        </div>

                        <div class="mt-4 rounded-xl
                                    bg-primary/5 dark:bg-primary/10 p-4">

                            <p class="text-xs leading-relaxed
                                      text-gray-600 dark:text-gray-300">

                                {{ $tr(
                                    'Cette préférence ne concerne pas les messages indispensables relatifs à vos achats, vos licences ou la sécurité de votre compte.',
                                    'This preference does not affect essential messages concerning your purchases, licenses or account security.'
                                ) }}

                            </p>

                        </div>

                    </div>

                    <div class="flex justify-end gp-flex-safe">

                        <button type="submit"
                                class="{{ $buttonClass }}">

                            {{ __('messages.update_prefs') }}

                        </button>

                    </div>

                </form>


</div></div>
</section>
@endif

            {{-- =================================
                 COMMUNICATIONS COMMERCIALES
            ================================== --}}

            @unless($user->is_admin)

                @if($activeSection === 'marketing')
<section id="marketing"
                         class="{{ $sectionClass }}">
<div class="gp-settings-panel">
<div class="flex items-center gap-3 min-h-12 gp-flex-safe">

                        <div class="w-11 h-11 rounded-xl bg-primary/10
                                    text-primary flex items-center
                                    justify-center shrink-0 gp-flex-safe">

                            <svg class="w-6 h-6"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.7">

                                <rect x="3" y="5"
                                      width="18" height="14" rx="2"/>

                                <path d="m3 7 9 6 9-6"/>

                            </svg>

                        </div>

                        <div>

                            <h2 class="text-lg sm:text-xl font-bold
                                       text-slate-900 dark:text-white">

                                {{ $tr(
                                    'Communications commerciales',
                                    'Marketing communications'
                                ) }}

                            </h2>

                            <p class="text-sm text-gray-500
                                      dark:text-gray-400 mt-1">

                                {{ $tr(
                                    'Gérez les offres et actualités que vous souhaitez recevoir.',
                                    'Manage the offers and news you wish to receive.'
                                ) }}

                            </p>

                        </div>

                    <span class="ml-auto shrink-0 text-primary gp-settings-chevron" aria-hidden="true">&#9662;</span></div>
<div class="pt-6 min-w-0">
@if(session('status') === 'marketing-updated')

                        <div role="status"
                             class="{{ $successClass }}">

                            {{ $tr(
                                'Vos préférences de communication ont été enregistrées.',
                                'Your communication preferences have been saved.'
                            ) }}

                        </div>

                    @endif

                    {{-- STATUT DU CONSENTEMENT --}}

                    <div class="flex flex-wrap items-center
                                justify-between gap-4 p-4 mb-6
                                bg-slate-50 dark:bg-gray-900 rounded-xl gp-flex-safe">

                        <span class="text-sm font-semibold
                                     text-slate-700 dark:text-gray-300">

                            {{ $tr(
                                'Votre abonnement',
                                'Your subscription'
                            ) }}

                        </span>

                        @if($marketingConsent)

                            <span class="inline-flex items-center gap-2
                                         bg-emerald-100 text-emerald-700
                                         dark:bg-emerald-900/30
                                         dark:text-emerald-400
                                         rounded-full px-3 py-1.5
                                         text-xs font-bold">

                                <span class="w-2 h-2 rounded-full
                                             bg-emerald-500">
                                </span>

                                {{ $tr('Abonné', 'Subscribed') }}

                            </span>

                        @else

                            <span class="inline-flex items-center gap-2
                                         bg-gray-200 text-gray-700
                                         dark:bg-gray-700
                                         dark:text-gray-300
                                         rounded-full px-3 py-1.5
                                         text-xs font-bold">

                                <span class="w-2 h-2 rounded-full
                                             bg-gray-400">
                                </span>

                                {{ $tr(
                                    'Non abonné',
                                    'Not subscribed'
                                ) }}

                            </span>

                        @endif

                    </div>

                    @if($marketingConsent && $user->marketing_consent_at)

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mb-5">

                            {{ $tr(
                                'Consentement enregistré le :',
                                'Consent recorded on:'
                            ) }}

                            {{ $user->marketing_consent_at->format(
                                $isFrench ? 'd/m/Y H:i' : 'm/d/Y H:i'
                            ) }}

                        </p>

                    @endif

                    {{-- VERIFICATION EMAIL --}}

                    @if(!$user->email_verified_at)

                        <div class="rounded-xl p-4 mb-6
                                    bg-amber-50 dark:bg-amber-900/20
                                    border border-amber-200
                                    dark:border-amber-800">

                            <p class="text-sm font-bold text-amber-700
                                      dark:text-amber-400">

                                {{ $tr(
                                    'Vérification de votre adresse e-mail',
                                    'Email verification'
                                ) }}

                            </p>

                            <p class="text-sm text-amber-700
                                      dark:text-amber-400 mt-2">

                                {{ $tr(
                                    'Votre adresse e-mail doit être vérifiée avant de pouvoir vous abonner aux communications commerciales.',
                                    'Your email address must be verified before subscribing to marketing communications.'
                                ) }}

                            </p>

                            @if(Route::has('verification.send'))

                                <form method="POST"
                                      action="{{ route('verification.send') }}"
                                      class="mt-4">

                                    @csrf

                                    <button type="submit"
                                            class="text-sm font-bold
                                                   text-primary
                                                   hover:underline">

                                        {{ $tr(
                                            'Envoyer un lien de vérification',
                                            'Send verification link'
                                        ) }}

                                    </button>

                                </form>

                            @endif

                            @if(session('gestphar_mail_unavailable'))
                                <p role="alert" class="text-sm text-amber-700 dark:text-amber-400 mt-3">{{ session('gestphar_mail_unavailable') }}</p>
                            @endif
                            @if(session('status') === 'verification-link-sent')

                                <p class="text-sm font-semibold
                                          text-emerald-700
                                          dark:text-emerald-400 mt-3">

                                    {{ $tr(
                                        'Un lien de vérification vous a été envoyé.',
                                        'A verification link has been sent to you.'
                                    ) }}

                                </p>

                            @endif

                        </div>

                    @endif

                    {{-- FORMULAIRE DE CONSENTEMENT --}}

                    <form method="POST"
                          action="{{ route('settings.marketing') }}"
                          class="space-y-5">

                        @csrf

                        <input type="hidden"
                               name="marketing_consent"
                               value="0">

                        <label class="flex items-start gap-4
                                      rounded-2xl border
                                      border-slate-200
                                      dark:border-gray-600
                                      bg-slate-50/50
                                      dark:bg-gray-900/50
                                      p-5 cursor-pointer gp-flex-safe">

                            <input type="checkbox"
                                   name="marketing_consent"
                                   value="1"
                                   @checked(old('marketing_consent', $marketingConsent))
                                   @disabled(!$user->email_verified_at && !$marketingConsent)
                                   class="w-5 h-5 mt-1 shrink-0
                                          rounded border-gray-300
                                          text-primary focus:ring-primary
                                          disabled:opacity-50">

                            <span>

                                <span class="block text-sm font-bold
                                             text-slate-900 dark:text-white">

                                    {{ $tr(
                                        'Recevoir les communications de GESTPHAR',
                                        'Receive GESTPHAR communications'
                                    ) }}

                                </span>

                                <span class="block text-sm text-gray-500
                                             dark:text-gray-400 mt-2
                                             leading-relaxed">

                                    {{ $tr(
                                        'J’accepte de recevoir par e-mail les offres spéciales, les codes promotionnels, les actualités et les informations commerciales de GESTPHAR.',
                                        'I agree to receive special offers, promotional codes, news and marketing information from GESTPHAR by email.'
                                    ) }}

                                </span>

                            </span>

                        </label>

                        @error('marketing_consent')

                            <p class="text-sm text-red-600
                                      dark:text-red-400">

                                {{ $message }}

                            </p>

                        @enderror

                        {{-- CONFIDENTIALITE --}}

                        <div class="rounded-xl bg-primary/5
                                    dark:bg-primary/10 p-4">

                            <div class="flex items-start gap-3 gp-flex-safe">

                                <svg class="w-5 h-5 shrink-0 text-primary"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.7">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M12 22s8-4 8-12V5l-8-3-8 3v5c0 8 8 12 8 12Z"/>

                                    <path d="m9 12 2 2 4-4"/>

                                </svg>

                                <p class="text-xs leading-relaxed
                                          text-gray-600 dark:text-gray-300">

                                    {{ $tr(
                                        'Votre consentement est facultatif. Vous pouvez vous désinscrire à tout moment depuis cette page ou depuis le lien présent dans nos e-mails. Les messages indispensables concernant vos achats, licences et la sécurité de votre compte ne sont pas concernés.',
                                        'Your consent is optional. You can unsubscribe at any time from this page or using the link in our emails. Essential messages concerning purchases, licenses and account security are not affected.'
                                    ) }}

                                </p>

                            </div>

                        </div>

                        <div class="flex justify-end gp-flex-safe">

                            <button type="submit"
                                    class="{{ $buttonClass }}">

                                {{ $tr(
                                    'Enregistrer mes préférences',
                                    'Save my preferences'
                                ) }}

                            </button>

                        </div>

                    </form>


</div></div>
</section>
@endif

            @endunless

            {{-- =================================
                 SECURITE ET MOT DE PASSE
            ================================== --}}

            @if($activeSection === 'security')
<section id="security"
                     class="{{ $sectionClass }}">
<div class="gp-settings-panel">
<div class="flex items-center gap-3 min-h-12 gp-flex-safe">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center gp-flex-safe">

                        <svg class="w-6 h-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <rect x="5" y="10"
                                  width="14" height="11" rx="2"/>

                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                        </svg>

                    </div>

                    <h2 class="text-lg sm:text-xl font-bold
                               text-slate-900 dark:text-white">

                        {{ __('messages.change_password') }}

                    </h2>

                <span class="ml-auto shrink-0 text-primary gp-settings-chevron" aria-hidden="true">&#9662;</span></div>
<div class="pt-6 min-w-0">


                @if(session('status') === 'password-updated')

                    <div role="status" class="{{ $successClass }}">

                        {{ __('messages.updated_success') }}

                    </div>

                @endif

                {{-- GESTPHAR_REST03_PASSWORD --}}

<form id="gp-password-wizard"
      method="POST"
      action="{{ route('user-password.update') }}"
      data-confirm-url="{{ route('gp.settings.password.verify') }}"
      class="space-y-6 max-w-xl mx-auto">

    @csrf
    @method('PUT')

    <div class="grid grid-cols-3 gap-2"
         aria-hidden="true">

        @foreach([1, 2, 3] as $step)
            <div data-progress="{{ $step }}"
                 class="h-1.5 rounded-full bg-slate-200 dark:bg-gray-700">
            </div>
        @endforeach

    </div>

    <p id="gp-password-progress"
       class="text-xs font-bold uppercase tracking-wider text-primary"
       aria-live="polite">
    </p>

    <div id="gp-password-error"
         role="alert"
         hidden
         class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:bg-red-900/20 dark:text-red-400">
    </div>

    @if($errors->getBag('updatePassword')->any())
        <div role="alert"
             class="rounded-xl bg-red-50 dark:bg-red-900/20 p-4 text-sm text-red-700 dark:text-red-400">

            @foreach($errors->getBag('updatePassword')->all() as $error)
                <p>{{ $error }}</p>
            @endforeach

        </div>
    @endif

    @php
        $passwordSteps = [
            1 => [
                'field' => 'current_password',
                'title' => $tr(
                    'Saisissez votre mot de passe actuel',
                    'Enter your current password'
                ),
                'description' => $tr(
                    'Confirmez votre identité pour continuer.',
                    'Confirm your identity to continue.'
                ),
                'autocomplete' => 'current-password',
            ],
            2 => [
                'field' => 'password',
                'title' => $tr(
                    'Créez votre nouveau mot de passe',
                    'Create your new password'
                ),
                'description' => $tr(
                    'Choisissez un mot de passe sécurisé et unique.',
                    'Choose a secure and unique password.'
                ),
                'autocomplete' => 'new-password',
            ],
            3 => [
                'field' => 'password_confirmation',
                'title' => $tr(
                    'Confirmez votre nouveau mot de passe',
                    'Confirm your new password'
                ),
                'description' => $tr(
                    'Saisissez-le une nouvelle fois pour confirmer.',
                    'Enter it again to confirm.'
                ),
                'autocomplete' => 'new-password',
            ],
        ];
    @endphp

    @foreach($passwordSteps as $step => $item)

        <div data-password-step="{{ $step }}"
             @if($step !== 1) hidden @endif
             class="space-y-4">

            <div>
                <h3 class="text-xl font-bold text-slate-900 dark:text-white">
                    {{ $item['title'] }}
                </h3>

                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    {{ $item['description'] }}
                </p>
            </div>

            <label for="{{ $item['field'] }}"
                   class="{{ $labelClass }}">
                {{ $item['title'] }}
            </label>

            <div class="relative">

                <input id="{{ $item['field'] }}"
                       name="{{ $item['field'] }}"
                       type="password"
                       autocomplete="{{ $item['autocomplete'] }}"
                       required
                       class="{{ $inputClass }} pr-20">

                <button type="button"
                        onclick="togglePassword('{{ $item['field'] }}', this)"
                        aria-pressed="false"
                        aria-label="{{ $tr('Afficher ou masquer le mot de passe', 'Show or hide password') }}"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-primary">

                    <svg class="w-5 h-5"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.7"
                         aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>

                </button>

            </div>

            @error($item['field'], 'updatePassword')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            @error($item['field'])
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

        </div>

    @endforeach

    <div class="flex flex-wrap justify-between gap-3">

        <button type="button"
                id="gp-password-back"
                hidden
                class="px-5 py-3 rounded-xl border border-slate-200 dark:border-gray-600 text-sm font-semibold">

            {{ $tr('Retour', 'Back') }}

        </button>

        <button type="button"
                id="gp-password-next"
                class="{{ $buttonClass }} ml-auto">

            {{ $tr('Continuer', 'Continue') }}

        </button>

        <button type="submit"
                id="gp-password-submit"
                hidden
                class="{{ $buttonClass }} ml-auto">

            {{ $tr('Modifier mon mot de passe', 'Change my password') }}

        </button>

    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
        {{ $tr(
            'Ne communiquez jamais votre mot de passe à une autre personne.',
            'Never share your password with another person.'
        ) }}
    </p>

</form>

<script>
(() => {
    const form = document.getElementById('gp-password-wizard');

    if (!form) return;

    const french = @json($isFrench);
    const current = form.elements.current_password;
    const password = form.elements.password;
    const confirmation = form.elements.password_confirmation;
    const next = document.getElementById('gp-password-next');
    const back = document.getElementById('gp-password-back');
    const submit = document.getElementById('gp-password-submit');
    const error = document.getElementById('gp-password-error');

    let step = 1;
    let busy = false;
    let verified = false;

    function showError(message) {
        error.textContent = message;
        error.hidden = false;
    }

    function clearError() {
        error.textContent = '';
        error.hidden = true;
    }

    function render() {
        form.querySelectorAll('[data-password-step]').forEach(panel => {
            panel.hidden = Number(panel.dataset.passwordStep) !== step;
        });

        form.querySelectorAll('[data-progress]').forEach(bar => {
            const active = Number(bar.dataset.progress) <= step;
            bar.classList.toggle('bg-primary', active);
            bar.classList.toggle('bg-slate-200', !active);
            bar.classList.toggle('dark:bg-gray-700', !active);
        });

        document.getElementById('gp-password-progress').textContent =
            (french ? 'Étape ' : 'Step ') + step + ' / 3';

        back.hidden = step === 1;
        next.hidden = step === 3;
        submit.hidden = step !== 3;

        clearError();
    }

    current.addEventListener('input', () => {
        verified = false;
    });

    next.addEventListener('click', async () => {
        if (busy) return;

        clearError();

        if (step === 1) {
            if (!current.reportValidity()) return;

            busy = true;
            next.disabled = true;

            try {
                const response = await fetch(form.dataset.confirmUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.elements._token.value
                    },
                    body: JSON.stringify({
                        password: current.value
                    })
                });

                if (!response.ok || response.redirected) {

                    if (response.status === 422) {
                        throw new Error(french
                            ? 'Le mot de passe actuel est incorrect.'
                            : 'The current password is incorrect.');
                    }

                    if (response.status === 429) {
                        throw new Error(french
                            ? 'Veuillez patienter avant de réessayer.'
                            : 'Please wait before trying again.');
                    }

                    throw new Error(french
                        ? 'La vérification a échoué. Veuillez réessayer.'
                        : 'Verification failed. Please try again.');
                }

                const result = await response.json();

                if (result.verified !== true) {
                    throw new Error(french
                        ? 'La vérification a échoué.'
                        : 'Verification failed.');
                }


                verified = true;
                step = 2;
                render();
                password.focus();

            } catch (exception) {
                showError(exception.message);
            } finally {
                busy = false;
                next.disabled = false;
            }

            return;
        }

        if (step === 2) {
            if (!password.reportValidity()) return;

            step = 3;
            render();
            confirmation.focus();
        }
    });

    back.addEventListener('click', () => {
        if (busy) return;

        confirmation.value = '';

        if (step === 2) {
            verified = false;
            password.value = '';
            current.value = '';
        }

        step = Math.max(1, step - 1);
        render();
    });

    form.addEventListener('keydown', event => {
        if (event.key === 'Enter' && step < 3) {
            event.preventDefault();
            next.click();
        }
    });

    form.addEventListener('submit', event => {
        if (busy || step !== 3 || !verified) {
            event.preventDefault();
            return;
        }

        if (password.value !== confirmation.value) {
            event.preventDefault();

            showError(french
                ? 'Les deux mots de passe ne correspondent pas.'
                : 'The passwords do not match.');

            confirmation.value = '';
            confirmation.focus();
            return;
        }

        busy = true;
        submit.disabled = true;
    });

    window.addEventListener('pagehide', () => {
        form.reset();
        verified = false;
    });

    window.addEventListener('pageshow', event => {

        if (!event.persisted) return;

        form.reset();

        [current, password, confirmation].forEach(field => {
            field.value = '';
            field.type = 'password';
        });

        form.querySelectorAll('[aria-pressed]').forEach(button => {
            button.setAttribute('aria-pressed', 'false');
        });

        step = 1;
        busy = false;
        verified = false;

        next.disabled = false;
        submit.disabled = false;

        render();
    });

    render();
})();
</script>


</div></div>
</section>
@endif

        </div>

    </div>

</div>

<style>
.settings-nav-link {
    min-height: 48px;
    overflow-wrap: anywhere;
}
.settings-nav-link:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}
.gp-settings-panel > summary {
    cursor: default;
}
.gp-settings-chevron {
    display: none;
}
#preferences[data-settings-page="notifications"] form > :not(#notifications):not(.flex.justify-end):not(input) {
    display: none;
}
#preferences[data-settings-page="preferences"] #notifications {
    display: none;
}
</style>
<style>
.gp-settings-panel > summary::-webkit-details-marker { display:none; }
.gp-settings-panel > summary:focus-visible { outline:2px solid currentColor; outline-offset:4px; border-radius:8px; }
.gp-settings-panel[open] > summary .gp-settings-chevron { transform:rotate(180deg); }
@media (prefers-reduced-motion: no-preference) { .gp-settings-chevron { transition:transform .18s ease; } }
</style>
<script>
    function gpOpenSettingsSection() {
        const id = location.hash.slice(1);
        const section = document.getElementById(id);
        const panel = section && section.querySelector('details.gp-settings-panel');
        if (panel) panel.open = true;
    }
    window.addEventListener('hashchange', gpOpenSettingsSection);
    document.addEventListener('DOMContentLoaded', gpOpenSettingsSection);
    document.querySelectorAll('.settings-nav-link').forEach(link => {
        link.addEventListener('click', () => {
            const section = document.getElementById(link.hash.slice(1));
            const panel = section && section.querySelector('details.gp-settings-panel');
            if (panel) panel.open = true;
        });
    });

    // ============================================
    // PREVISUALISATION DE LA PHOTO
    // ============================================

    let profilePreviewUrl = null;

    function previewProfilePhoto(event) {

        const input = event.target;

        const file = input.files[0];

        const preview = document.getElementById(
            'photo-preview'
        );

        const placeholder = document.getElementById(
            'photo-placeholder'
        );

        const error = document.getElementById(
            'photo-validation-error'
        );

        const isFrench = @json($isFrench);

        const allowedTypes = [

            'image/jpeg',

            'image/png',

            'image/webp'

        ];

        if (profilePreviewUrl) {

            URL.revokeObjectURL(
                profilePreviewUrl
            );

            profilePreviewUrl = null;
        }

        preview.removeAttribute('src');

        preview.classList.add('hidden');

        placeholder.classList.remove('hidden');

        error.classList.add('hidden');

        error.textContent = '';

        if (!file) {

            return;
        }

        // ========================================
        // VALIDATION DU FORMAT
        // ========================================

        if (!allowedTypes.includes(file.type)) {

            input.value = '';

            error.textContent = isFrench

                ? 'Veuillez sélectionner une image JPG, PNG ou WEBP.'

                : 'Please select a JPG, PNG or WEBP image.';

            error.classList.remove('hidden');

            return;
        }

        // ========================================
        // VALIDATION DE LA TAILLE
        // ========================================

        if (file.size > 2 * 1024 * 1024) {

            input.value = '';

            error.textContent = isFrench

                ? 'La taille maximale autorisée est de 2 Mo.'

                : 'The maximum allowed file size is 2 MB.';

            error.classList.remove('hidden');

            return;
        }

        profilePreviewUrl = URL.createObjectURL(
            file
        );

        preview.src = profilePreviewUrl;

        preview.classList.remove('hidden');

        placeholder.classList.add('hidden');
    }

    // ============================================
    // AFFICHAGE DES MOTS DE PASSE
    // ============================================

    function togglePassword(fieldId, button) {

        const field = document.getElementById(
            fieldId
        );

        if (!field) {

            return;
        }

        const visible = field.type === 'password';

        field.type = visible

            ? 'text'

            : 'password';

        button.setAttribute(

            'aria-pressed',

            String(visible)

        );

        button.classList.toggle(

            'text-primary',

            visible

        );
    }

    // ============================================
    // INITIALISATION
    // ============================================

    document.addEventListener(
        'DOMContentLoaded',
        function () {

            // ====================================
            // PROTECTION DU CHANGEMENT D'EMAIL
            // ====================================

            const emailInput = document.getElementById(
                'email'
            );

            const passwordContainer = document.getElementById(
                'email-password-container'
            );

            const passwordInput = document.getElementById(
                'profile-current-password'
            );

            const originalEmail = @json(
                strtolower(trim($user->email))
            );

            if (
                emailInput

                && passwordContainer

                && passwordInput
            ) {

                function checkEmailChange() {

                    const currentEmail = emailInput.value

                        .trim()

                        .toLowerCase();

                    const changed = currentEmail !== originalEmail;

                    passwordContainer.classList.toggle(

                        'hidden',

                        !changed

                    );

                    passwordInput.required = changed;

                    passwordInput.disabled = !changed;

                    if (!changed) {

                        passwordInput.value = '';
                    }
                }

                emailInput.addEventListener(

                    'input',

                    checkEmailChange

                );

                checkEmailChange();
            }

            // ====================================
            // NAVIGATION LATERALE
            // ====================================

            const navigationLinks = document.querySelectorAll(
                '.settings-nav-link'
            );

            navigationLinks.forEach(function (link) {

                link.addEventListener(
                    'click',
                    function () {

                        navigationLinks.forEach(function (item) {

                            item.classList.remove(

                                'bg-primary/10',

                                'text-primary'

                            );

                            item.classList.add(

                                'text-gray-600',

                                'dark:text-gray-300'

                            );

                        });

                        link.classList.remove(

                            'text-gray-600',

                            'dark:text-gray-300'

                        );

                        link.classList.add(

                            'bg-primary/10',

                            'text-primary'

                        );

                    }
                );

            });

        }
    );

    // ============================================
    // LIBERATION DE LA MEMOIRE
    // ============================================

    window.addEventListener(
        'pagehide',
        function () {

            if (profilePreviewUrl) {

                URL.revokeObjectURL(
                    profilePreviewUrl
                );

                profilePreviewUrl = null;
            }

        }
    );

</script>


{{-- GESTPHAR_REST04_FORMS --}}

<script>
window.addEventListener('pageshow', event => {

    if (!event.persisted) return;

    const photo = document.getElementById(
        'profile-photo-input'
    );

    if (photo) {

        photo.value = '';

        if (typeof previewProfilePhoto === 'function') {
            previewProfilePhoto({target: photo});
        }
    }

    const currentPassword = document.getElementById(
        'profile-current-password'
    );

    if (currentPassword) {
        currentPassword.value = '';
        currentPassword.type = 'password';
    }
});
</script>

@endsection
