@extends('layouts.app')

@section('title', __('messages.settings'))

@section('content')

@php
    $user = Auth::user();
    $isFrench = app()->getLocale() !== 'en';

    $avatarUrl = null;

    if ($user->profile_photo_path) {
        try {
            $avatarUrl = Storage::disk('public')
                ->url($user->profile_photo_path);
        } catch (\Throwable $e) {
            $avatarUrl = null;
        }
    }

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
    ];

    if (!$user->is_admin) {
        $navigation[] = [
            'id' => 'marketing',
            'label' => $isFrench
                ? 'Communications commerciales'
                : 'Marketing communications',
            'icon' => 'M3 5h18v14H3zM3 7l9 6 9-6',
        ];
    }

    $navigation[] = [
        'id' => 'security',
        'label' => __('messages.change_password'),
        'icon' => 'M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3',
    ];

    $sectionClass = 'bg-white dark:bg-gray-800 rounded-3xl border border-slate-100 dark:border-gray-700 shadow-sm p-6 sm:p-8 scroll-mt-24';

    $inputClass = 'w-full px-4 py-3.5 bg-slate-50 dark:bg-gray-900 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none text-slate-900 dark:text-white text-sm transition';

    $buttonClass = 'w-full sm:w-auto bg-primary text-white px-6 py-3 rounded-xl font-bold hover:bg-secondary transition text-sm shadow-lg shadow-primary/20';

    $labelClass = 'block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2';

    $successClass = 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800 rounded-xl p-4 mb-6 text-sm font-medium';
@endphp

<div class="max-w-6xl mx-auto px-4 py-8 sm:py-12 lg:py-16">

    {{-- EN-TÊTE --}}

    <div class="mb-8">

        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center gap-2 text-sm font-semibold
                  text-gray-500 dark:text-gray-400 hover:text-primary
                  transition mb-5">

            <svg class="w-4 h-4"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="2">

                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M19 12H5m7 7-7-7 7-7"/>

            </svg>

            {{ __('messages.dashboard') }}

        </a>

        <p class="text-xs font-bold uppercase tracking-widest
                  text-primary mb-2">
            GESTPHAR
        </p>

        <h1 class="text-2xl sm:text-3xl lg:text-4xl
                   font-extrabold text-slate-900 dark:text-white">

            {{ __('messages.settings') }}

        </h1>

        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">

            {{ $isFrench
                ? 'Gérez votre compte, vos préférences et votre sécurité.'
                : 'Manage your account, preferences and security.' }}

        </p>

    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4
                gap-6 lg:gap-8 items-start">

        {{-- NAVIGATION LATÉRALE --}}

        <aside class="lg:col-span-1 lg:sticky lg:top-24">

            <div class="bg-white dark:bg-gray-800 rounded-2xl
                        border border-slate-100 dark:border-gray-700
                        shadow-sm p-3">

                <nav class="grid grid-cols-1 sm:grid-cols-2
                            lg:grid-cols-1 gap-2">

                    @foreach($navigation as $item)

                        <a href="#{{ $item['id'] }}"
                           class="settings-nav-link flex items-center
                                  gap-3 px-4 py-3 rounded-xl
                                  text-sm font-medium transition
                                  {{ $loop->first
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

        {{-- CONTENU PRINCIPAL --}}

        <div class="lg:col-span-3 space-y-6 min-w-0">

            {{-- PROFIL UTILISATEUR --}}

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
                                items-center sm:items-start gap-6">

                        {{-- AVATAR --}}

                        <div class="w-24 h-24 sm:w-28 sm:h-28
                                    rounded-3xl bg-primary text-white
                                    overflow-hidden shrink-0
                                    flex items-center justify-center
                                    text-3xl font-extrabold
                                    ring-4 ring-primary/10">

                            @if($avatarUrl)

                                <img src="{{ $avatarUrl }}"
                                     alt="{{ __('messages.profile_photo') }}"
                                     referrerpolicy="no-referrer"
                                     class="w-full h-full object-cover">

                            @else

                                {{ $user->initials() }}

                            @endif

                        </div>

                        <div class="flex-1 min-w-0
                                    text-center sm:text-left">

                            <h2 class="text-xl sm:text-2xl font-extrabold
                                       text-slate-900 dark:text-white
                                       break-words">

                                {{ $user->name }}

                            </h2>

                            <p class="text-sm text-gray-500
                                      dark:text-gray-400 mt-1 break-all">

                                {{ $user->email }}

                            </p>

                            {{-- STATUT DE VÉRIFICATION --}}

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

                                        {{ $isFrench
                                            ? 'Adresse e-mail vérifiée'
                                            : 'Email verified' }}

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

                                        {{ $isFrench
                                            ? 'Adresse e-mail non vérifiée'
                                            : 'Email not verified' }}

                                    </span>

                                @endif

                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2
                                        gap-4 mt-6">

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

            {{-- PHOTO DE PROFIL CLOUDFLARE R2 --}}

            <section id="profile-photo" class="{{ $sectionClass }}">

                <div class="flex items-center gap-3 mb-6">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center">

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

                </div>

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
                                    justify-center">

                            <img id="photo-preview"
                                 alt="{{ $isFrench ? 'Aperçu' : 'Preview' }}"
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

                            {{ $isFrench
                                ? 'Formats JPG, PNG et WEBP. Taille maximale : 2 Mo.'
                                : 'JPG, PNG and WEBP formats. Maximum size: 2 MB.' }}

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

                    <div class="flex justify-end">

                        <button type="submit" class="{{ $buttonClass }}">

                            {{ __('messages.upload') }}

                        </button>

                    </div>

                </form>

            </section>

            {{-- MODIFICATION DES INFORMATIONS --}}

            <section id="edit-info" class="{{ $sectionClass }}">

                <div class="flex items-center gap-3 mb-6">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center">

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

                </div>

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

                        <label for="name" class="{{ $labelClass }}">

                            {{ __('messages.full_name') }}

                        </label>

                        <input id="name"
                               type="text"
                               name="name"
                               value="{{ old('name', $user->name) }}"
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

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                        <div>

                            <label for="email" class="{{ $labelClass }}">

                                {{ __('messages.email') }}

                            </label>

                            <input id="email"
                                   type="email"
                                   name="email"
                                   value="{{ old('email', $user->email) }}"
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

                            <label for="phone" class="{{ $labelClass }}">

                                {{ __('messages.phone') }}

                            </label>

                            <input id="phone"
                                   type="tel"
                                   name="phone"
                                   value="{{ old('phone', $user->phone) }}"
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

                            {{ $isFrench
                                ? 'Confirmez votre identité pour modifier votre adresse e-mail.'
                                : 'Confirm your identity to change your email address.' }}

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
                                    aria-label="{{ $isFrench
                                        ? 'Afficher le mot de passe'
                                        : 'Show password' }}"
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

                            {{ $isFrench
                                ? 'Le changement d’adresse e-mail réinitialisera sa vérification et votre consentement commercial.'
                                : 'Changing your email will reset its verification and your marketing consent.' }}

                        </p>

                    </div>

                    <div class="flex justify-end pt-2">

                        <button type="submit" class="{{ $buttonClass }}">

                            {{ __('messages.save') }}

                        </button>

                    </div>

                </form>

            </section>

            {{-- APPARENCE ET LANGUE --}}

            <section id="preferences" class="{{ $sectionClass }}">

                <div class="flex items-center gap-3 mb-6">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center">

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

                </div>

                @if(session('status') === 'preferences-updated')

                    <div role="status" class="{{ $successClass }}">

                        {{ __('messages.updated_success') }}

                    </div>

                @endif

                <form method="POST"
                      action="{{ route('settings.preferences') }}"
                      class="space-y-6">

                    @csrf

                    <div>

                        <label for="locale" class="{{ $labelClass }}">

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

                    {{-- CHOIX DU THÈME --}}

                    <fieldset>

                        <legend class="{{ $labelClass }}">

                            {{ __('messages.theme') }}

                        </legend>

                        <div class="grid grid-cols-2 gap-4">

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
                                                text-gray-700 dark:text-gray-200">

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
                                                text-gray-700 dark:text-gray-200">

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

                    <div class="flex justify-end">

                        <button type="submit" class="{{ $buttonClass }}">

                            {{ __('messages.update_prefs') }}

                        </button>

                    </div>

                </form>

            </section>

            {{-- COMMUNICATIONS COMMERCIALES --}}

            @unless($user->is_admin)

                <section id="marketing" class="{{ $sectionClass }}">

                    <div class="flex items-center gap-3 mb-6">

                        <div class="w-11 h-11 rounded-xl bg-primary/10
                                    text-primary flex items-center
                                    justify-center shrink-0">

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

                                {{ $isFrench
                                    ? 'Communications commerciales'
                                    : 'Marketing communications' }}

                            </h2>

                            <p class="text-sm text-gray-500
                                      dark:text-gray-400 mt-1">

                                {{ $isFrench
                                    ? 'Gérez les offres et actualités que vous souhaitez recevoir.'
                                    : 'Manage the offers and news you wish to receive.' }}

                            </p>

                        </div>

                    </div>

                    @if(session('status') === 'marketing-updated')

                        <div role="status" class="{{ $successClass }}">

                            {{ $isFrench
                                ? 'Vos préférences de communication ont été enregistrées.'
                                : 'Your communication preferences have been saved.' }}

                        </div>

                    @endif

                    {{-- STATUT DU CONSENTEMENT --}}

                    <div class="flex flex-wrap items-center
                                justify-between gap-4 p-4 mb-6
                                bg-slate-50 dark:bg-gray-900 rounded-xl">

                        <span class="text-sm font-semibold
                                     text-slate-700 dark:text-gray-300">

                            {{ $isFrench
                                ? 'Votre abonnement'
                                : 'Your subscription' }}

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

                                {{ $isFrench ? 'Abonné' : 'Subscribed' }}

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

                                {{ $isFrench
                                    ? 'Non abonné'
                                    : 'Not subscribed' }}

                            </span>

                        @endif

                    </div>

                    @if($marketingConsent && $user->marketing_consent_at)

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 mb-5">

                            {{ $isFrench
                                ? 'Consentement enregistré le :'
                                : 'Consent recorded on:' }}

                            {{ $user->marketing_consent_at->format(
                                $isFrench ? 'd/m/Y H:i' : 'm/d/Y H:i'
                            ) }}

                        </p>

                    @endif

                    {{-- INFORMATION SUR LA VÉRIFICATION --}}

                    @if(!$user->email_verified_at)

                        <div class="rounded-xl p-4 mb-6
                                    bg-amber-50 dark:bg-amber-900/20
                                    border border-amber-200
                                    dark:border-amber-800">

                            <p class="text-sm font-bold text-amber-700
                                      dark:text-amber-400">

                                {{ $isFrench
                                    ? 'Vérification de votre adresse e-mail'
                                    : 'Email verification' }}

                            </p>

                            <p class="text-sm text-amber-700
                                      dark:text-amber-400 mt-2">

                                {{ $isFrench
                                    ? 'Votre adresse e-mail doit être vérifiée avant de pouvoir vous abonner aux communications commerciales.'
                                    : 'Your email address must be verified before subscribing to marketing communications.' }}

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

                                        {{ $isFrench
                                            ? 'Envoyer un lien de vérification'
                                            : 'Send verification link' }}

                                    </button>

                                </form>

                            @endif

                            @if(session('status') === 'verification-link-sent')

                                <p class="text-sm font-semibold
                                          text-emerald-700
                                          dark:text-emerald-400 mt-3">

                                    {{ $isFrench
                                        ? 'Un lien de vérification vous a été envoyé.'
                                        : 'A verification link has been sent to you.' }}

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
                                      p-5 cursor-pointer">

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

                                    {{ $isFrench
                                        ? 'Recevoir les communications de GESTPHAR'
                                        : 'Receive GESTPHAR communications' }}

                                </span>

                                <span class="block text-sm text-gray-500
                                             dark:text-gray-400 mt-2
                                             leading-relaxed">

                                    {{ $isFrench
                                        ? 'J’accepte de recevoir par e-mail les offres spéciales, les codes promotionnels, les actualités et les informations commerciales de GESTPHAR.'
                                        : 'I agree to receive special offers, promotional codes, news and marketing information from GESTPHAR by email.' }}

                                </span>

                            </span>

                        </label>

                        @error('marketing_consent')

                            <p class="text-sm text-red-600
                                      dark:text-red-400">

                                {{ $message }}

                            </p>

                        @enderror

                        {{-- CONFIDENTIALITÉ --}}

                        <div class="rounded-xl bg-primary/5
                                    dark:bg-primary/10 p-4">

                            <div class="flex items-start gap-3">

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

                                    {{ $isFrench
                                        ? 'Votre consentement est facultatif. Vous pouvez vous désinscrire à tout moment depuis cette page ou depuis le lien présent dans nos e-mails. Les messages indispensables concernant vos achats, licences et la sécurité de votre compte ne sont pas concernés.'
                                        : 'Your consent is optional. You can unsubscribe at any time from this page or using the link in our emails. Essential messages concerning purchases, licenses and account security are not affected.' }}

                                </p>

                            </div>

                        </div>

                        <div class="flex justify-end">

                            <button type="submit" class="{{ $buttonClass }}">

                                {{ $isFrench
                                    ? 'Enregistrer mes préférences'
                                    : 'Save my preferences' }}

                            </button>

                        </div>

                    </form>

                </section>

            @endunless

            {{-- SÉCURITÉ ET MOT DE PASSE --}}

            <section id="security" class="{{ $sectionClass }}">

                <div class="flex items-center gap-3 mb-6">

                    <div class="w-11 h-11 rounded-xl bg-primary/10
                                text-primary flex items-center
                                justify-center">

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

                </div>

                @if(session('status') === 'password-updated')

                    <div role="status" class="{{ $successClass }}">

                        {{ __('messages.updated_success') }}

                    </div>

                @endif

                <form method="POST"
                      action="{{ route('user-password.update') }}"
                      class="space-y-5">

                    @csrf
                    @method('PUT')

                    @foreach([
                        'current_password' => __('messages.current_password'),
                        'password' => __('messages.new_password'),
                        'password_confirmation' => __('messages.confirm_password'),
                    ] as $field => $label)

                        <div>

                            <label for="{{ $field }}"
                                   class="{{ $labelClass }}">

                                {{ $label }}

                            </label>

                            <div class="relative">

                                <input id="{{ $field }}"
                                       type="password"
                                       name="{{ $field }}"
                                       autocomplete="{{ $field === 'current_password'
                                           ? 'current-password'
                                           : 'new-password' }}"
                                       required
                                       class="{{ $inputClass }} pr-14">

                                <button type="button"
                                        onclick="togglePassword('{{ $field }}', this)"
                                        aria-label="{{ $isFrench
                                            ? 'Afficher ou masquer le mot de passe'
                                            : 'Show or hide password' }}"
                                        aria-pressed="false"
                                        class="absolute right-4 top-1/2
                                               -translate-y-1/2
                                               text-gray-400
                                               hover:text-primary transition">

                                    <svg class="w-5 h-5"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.7">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="M2 12s3.5-7 10-7
                                                 10 7 10 7-3.5 7-10 7
                                                 -10-7-10-7Z"/>

                                        <circle cx="12" cy="12" r="3"/>

                                    </svg>

                                </button>

                            </div>

                            @error($field, 'updatePassword')

                                <p class="text-sm text-red-600
                                          dark:text-red-400 mt-2">

                                    {{ $message }}

                                </p>

                            @enderror

                            @error($field)

                                <p class="text-sm text-red-600
                                          dark:text-red-400 mt-2">

                                    {{ $message }}

                                </p>

                            @enderror

                        </div>

                    @endforeach

                    <div class="rounded-xl bg-slate-50
                                dark:bg-gray-900 p-4">

                        <p class="text-sm font-semibold
                                  text-slate-700 dark:text-gray-300 mb-2">

                            {{ $isFrench
                                ? 'Conseils de sécurité'
                                : 'Security recommendations' }}

                        </p>

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400 leading-relaxed">

                            {{ $isFrench
                                ? 'Utilisez un mot de passe long, unique et difficile à deviner. Ne communiquez jamais votre mot de passe ou vos codes de sécurité à une autre personne.'
                                : 'Use a long, unique and hard-to-guess password. Never share your password or security codes with another person.' }}

                        </p>

                    </div>

                    <div class="flex justify-end pt-2">

                        <button type="submit" class="{{ $buttonClass }}">

                            {{ __('messages.change_password_btn') }}

                        </button>

                    </div>

                </form>

            </section>

        </div>

    </div>

</div>

<script>

    // ============================================
    // PRÉVISUALISATION DE LA PHOTO
    // ============================================

    let profilePreviewUrl = null;

    function previewProfilePhoto(event) {

        const input = event.target;

        const file = input.files[0];

        const preview = document.getElementById('photo-preview');

        const placeholder = document.getElementById('photo-placeholder');

        const error = document.getElementById('photo-validation-error');

        const isFrench = @json($isFrench);

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (profilePreviewUrl) {

            URL.revokeObjectURL(profilePreviewUrl);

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

        if (!allowedTypes.includes(file.type)) {

            input.value = '';

            error.textContent = isFrench
                ? 'Veuillez sélectionner une image JPG, PNG ou WEBP.'
                : 'Please select a JPG, PNG or WEBP image.';

            error.classList.remove('hidden');

            return;

        }

        if (file.size > 2 * 1024 * 1024) {

            input.value = '';

            error.textContent = isFrench
                ? 'La taille maximale autorisée est de 2 Mo.'
                : 'The maximum allowed file size is 2 MB.';

            error.classList.remove('hidden');

            return;

        }

        profilePreviewUrl = URL.createObjectURL(file);

        preview.src = profilePreviewUrl;

        preview.classList.remove('hidden');

        placeholder.classList.add('hidden');

    }

    // ============================================
    // AFFICHAGE DES MOTS DE PASSE
    // ============================================

    function togglePassword(fieldId, button) {

        const field = document.getElementById(fieldId);

        if (!field) {
            return;
        }

        const visible = field.type === 'password';

        field.type = visible ? 'text' : 'password';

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
    // PROTECTION DU CHANGEMENT D'EMAIL
    // ============================================

    document.addEventListener('DOMContentLoaded', function () {

        const emailInput = document.getElementById('email');

        const passwordContainer = document.getElementById(
            'email-password-container'
        );

        const passwordInput = document.getElementById(
            'profile-current-password'
        );

        const originalEmail = @json(strtolower(trim($user->email)));

        if (emailInput && passwordContainer && passwordInput) {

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

        // ========================================
        // NAVIGATION LATÉRALE
        // ========================================

        const navigationLinks = document.querySelectorAll(
            '.settings-nav-link'
        );

        navigationLinks.forEach(function (link) {

            link.addEventListener('click', function () {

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

            });

        });

    });

    // ============================================
    // LIBÉRATION DE LA MÉMOIRE DE PRÉVISUALISATION
    // ============================================

    window.addEventListener('pagehide', function () {

        if (profilePreviewUrl) {

            URL.revokeObjectURL(profilePreviewUrl);

            profilePreviewUrl = null;

        }

    });

</script>

@endsection