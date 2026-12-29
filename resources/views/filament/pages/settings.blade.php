<x-filament-panels::page>

    @php
        $fr = app()->getLocale() !== 'en';
    @endphp

    {{-- ============================================
         01. FEUILLE DE STYLE
         ============================================ --}}

    <link
        rel="stylesheet"
        href="{{ asset('css/gestphar-admin-settings.css') }}?v=4"
    >

    {{-- ============================================
         02. INTERFACE ET LOGIQUE ALPINE
         ============================================ --}}

    <div
        class="gp-settings"

        x-data="{

            opened: false,

            dirty() {

                const data = $wire.data || {};

                const initial = $wire.initialData || {};

                const norm = v =>
                    v == null
                        ? ''
                        : typeof v === 'boolean'
                            ? (v ? '1' : '0')
                            : String(v);

                return Object.keys(data).some(
                    k => norm(data[k]) !== norm(initial[k])
                );
            },

            confirmLeave() {

                return !this.dirty() || window.confirm(
                    @js($fr
                        ? 'Abandonner les modifications non enregistrées ?'
                        : 'Discard unsaved changes?')
                );
            },

            async choose(key) {

                if (key !== $wire.activeSection) {

                    if (!this.confirmLeave()) {
                        return;
                    }

                    await $wire.selectSection(key);
                }

                this.opened = true;
            },

            async back() {

                if (!this.confirmLeave()) {
                    return;
                }

                if (this.dirty()) {

                    await $wire.selectSection(
                        $wire.activeSection
                    );
                }

                this.opened = false;
            }
        }"

        x-on:beforeunload.window="
            if (dirty()) {
                $event.preventDefault();
                $event.returnValue = '';
            }
        "
    >

        {{-- ============================================
             03. STYLES COMPLEMENTAIRES
             ============================================ --}}

        <style>

            .gp-settings-content .fi-sc-tabs {
                display: block !important;
                width: 100%;
                min-width: 0;
            }

            .gp-settings-content .fi-sc-tabs > .fi-tabs {
                display: none !important;
            }

            .gp-settings-content .fi-sc-tabs-tab {
                width: 100%;
                min-width: 0;
            }

            .gp-settings .gp-settings-nav-item:disabled {
                opacity: 0.5;
                cursor: wait;
            }

            .gp-settings [x-cloak] {
                display: none !important;
            }

            @media (max-width: 767px) {

                .gp-settings .gp-mobile-hidden {
                    display: none !important;
                }

            }

        </style>

        {{-- ============================================
             04. EN-TETE
             ============================================ --}}

        <div class="gp-settings-header">

            <div>

                <h2 class="gp-settings-title">

                    {{ $fr
                        ? 'Réglages'
                        : 'Settings' }}

                </h2>

                <p class="gp-settings-description">

                    {{ $fr
                        ? 'Centre de configuration de GESTPHAR'
                        : 'GESTPHAR configuration center' }}

                </p>

            </div>

            <span class="gp-settings-language">

                {{ $this->editingLocale === 'en'
                    ? 'English'
                    : 'Français' }}

            </span>

        </div>

        {{-- ============================================
             05. ORGANISATION RESPONSIVE
             ============================================ --}}

        <div class="gp-settings-layout">

            {{-- ========================================
                 06. NAVIGATION LATERALE
                 ======================================== --}}

            <nav

                class="gp-settings-sidebar"

                :class="{
                    'gp-mobile-hidden': opened
                }"

                aria-label="{{ $fr
                    ? 'Sections des paramètres'
                    : 'Settings sections' }}"

            >

                {{-- ====================================
                     IDENTITE GESTPHAR
                     ==================================== --}}

                <div class="gp-settings-brand">

                    <div class="gp-settings-brand-logo">

                        <img
                            src="{{ asset('images/logo.png') }}"
                            alt="GESTPHAR"
                        >

                    </div>

                    <div>

                        <div class="gp-settings-brand-name">

                            GESTPHAR

                        </div>

                        <div class="gp-settings-brand-description">

                            {{ $fr
                                ? 'Administration et configuration'
                                : 'Administration and configuration' }}

                        </div>

                    </div>

                </div>

                {{-- ====================================
                     GROUPES DE PARAMETRES
                     ==================================== --}}

                @foreach (
                    array_chunk(
                        $this->sections(),
                        4,
                        true
                    ) as $group
                )

                    <div class="gp-settings-group">

                        <div class="gp-settings-group-card">

                            @foreach (
                                $group as $key => [
                                    $label,
                                    $icon,
                                    $color
                                ]
                            )

                                <button

                                    type="button"

                                    class="gp-settings-nav-item
                                        {{ $activeSection === $key
                                            ? 'is-active'
                                            : '' }}"

                                    x-on:click="choose(@js($key))"

                                    wire:loading.attr="disabled"

                                    @if ($activeSection === $key)

                                        aria-current="true"

                                    @endif

                                >

                                    {{-- ICONE COLOREE --}}

                                    <span
                                        class="gp-settings-icon
                                            gp-icon-{{ $color }}"
                                    >

                                        <x-filament::icon
                                            :icon="$icon"
                                        />

                                    </span>

                                    {{-- LIBELLE --}}

                                    <span class="gp-settings-nav-label">

                                        {{ $label }}

                                    </span>

                                    {{-- CHEVRON --}}

                                    <x-filament::icon

                                        icon="heroicon-o-chevron-right"

                                        class="gp-settings-chevron"

                                    />

                                </button>

                            @endforeach

                        </div>

                    </div>

                @endforeach

            </nav>

            {{-- ========================================
                 07. CONTENU DE LA SECTION ACTIVE
                 ======================================== --}}

            <div

                class="gp-settings-content"

                :class="{
                    'gp-mobile-hidden': !opened
                }"

            >

                {{-- ====================================
                     BOUTON RETOUR MOBILE
                     ==================================== --}}

                <button

                    type="button"

                    class="gp-settings-back"

                    x-on:click="back()"

                    wire:loading.attr="disabled"

                >

                    <x-filament::icon
                        icon="heroicon-o-chevron-left"
                    />

                    {{ $fr
                        ? 'Réglages'
                        : 'Settings' }}

                </button>

                {{-- ====================================
                     TITRE DE LA SECTION ACTIVE
                     ==================================== --}}

                <h2

                    class="gp-settings-title"

                    style="margin-bottom: 16px"

                >

                    {{ $this->sections()[$activeSection][0] }}

                </h2>

                {{-- ====================================
                     08. FORMULAIRE PRINCIPAL
                     ==================================== --}}

                <form

                    wire:submit="save"

                    class="gp-settings-form"

                    novalidate

                >

                    {{-- ================================
                         SCHEMA NATIF FILAMENT
                         ================================ --}}

                    <div

                        wire:key="settings-section-{{ $activeSection }}"

                    >

                        {{ $this->form }}

                    </div>

                    {{-- ================================
                         09. RESUME DES MODIFICATIONS
                         ================================ --}}

                    @if ($saveSummary)

                        <div

                            class="gp-settings-summary"

                            role="status"

                            aria-live="polite"

                        >

                            {{-- TITRE DU RESUME --}}

                            <h3 class="gp-settings-summary-title">

                                {{ $fr
                                    ? 'Modifications enregistrées'
                                    : 'Saved changes' }}

                            </h3>

                            <p class="gp-settings-summary-description">

                                {{ $fr
                                    ? 'Les paramètres suivants ont été mis à jour.'
                                    : 'The following settings have been updated.' }}

                            </p>

                            {{-- LISTE DES MODIFICATIONS --}}

                            @foreach (
                                $saveSummary as $key => $values
                            )

                                <div class="gp-settings-summary-row">

                                    {{-- NOM DU PARAMETRE --}}

                                    <div class="gp-settings-summary-label">

                                        {{ str_replace(
                                            '_',
                                            ' ',
                                            $key
                                        ) }}

                                    </div>

                                    {{-- ANCIENNES ET NOUVELLES VALEURS --}}

                                    <div class="gp-settings-summary-values">

                                        @foreach (
                                            ['old', 'new'] as $side
                                        )

                                            <div
                                                class="gp-settings-summary-{{ $side }}"
                                            >

                                                {{ $side === 'old'

                                                    ? ($fr
                                                        ? 'Avant'
                                                        : 'Before')

                                                    : ($fr
                                                        ? 'Après'
                                                        : 'After')
                                                }}

                                                :

                                                {{ is_bool($values[$side])

                                                    ? ($values[$side]

                                                        ? ($fr
                                                            ? 'Oui'
                                                            : 'Yes')

                                                        : ($fr
                                                            ? 'Non'
                                                            : 'No'))

                                                    : ($values[$side] ?? '—')
                                                }}

                                            </div>

                                        @endforeach

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    @endif

                    {{-- ================================
                         10. BARRE D'ENREGISTREMENT
                         ================================ --}}

                    <div class="gp-settings-save-bar">

                        {{-- ETAT DES MODIFICATIONS --}}

                        <span

                            class="gp-settings-unsaved"

                            x-show="dirty()"

                            x-cloak

                        >

                            {{ $fr
                                ? 'Modifications non enregistrées'
                                : 'Unsaved changes' }}

                        </span>

                        {{-- BOUTON ENREGISTRER --}}

                        <x-filament::button

                            type="submit"

                            color="success"

                            icon="heroicon-o-check"

                            x-bind:disabled="!dirty()"

                            wire:loading.attr="disabled"

                            wire:target="save,selectSection"

                        >

                            {{-- ETAT NORMAL --}}

                            <span

                                wire:loading.remove

                                wire:target="save"

                            >

                                {{ $fr
                                    ? 'Enregistrer'
                                    : 'Save changes' }}

                            </span>

                            {{-- ENREGISTREMENT EN COURS --}}

                            <span

                                wire:loading

                                wire:target="save"

                                role="status"

                            >

                                {{ $fr
                                    ? 'Enregistrement...'
                                    : 'Saving...' }}

                            </span>

                        </x-filament::button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</x-filament-panels::page>