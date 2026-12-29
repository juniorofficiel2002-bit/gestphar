<x-filament-panels::page>

    @php
        $fr = app()->getLocale() !== 'en';

        $stats = $this->statistics;

        $records = $this->records;

        $modules = $stats['modules'];

        $selectedCount = count($selected);

        $formatDate = static fn ($date) =>
            \Carbon\Carbon::parse($date)
                ->format($fr ? 'd/m/Y H:i' : 'Y-m-d H:i');
    @endphp

    <link
        rel="stylesheet"
        href="{{ asset('css/gestphar-admin-trash.css') }}?v=4"
    >

    <div class="gp-trash">

        {{-- ========================================
             01. EN-TETE
             ======================================== --}}

        <header class="gp-trash-header">

            <div class="gp-trash-heading">

                <div class="gp-trash-heading-icon">
                    <x-heroicon-o-trash />
                </div>

                <div>

                    <h2 class="gp-trash-title">
                        {{ $fr ? 'Corbeille générale' : 'General trash' }}
                    </h2>

                    <p class="gp-trash-subtitle">
                        {{ $fr
                            ? 'Consultez et restaurez les éléments supprimés de GESTPHAR.'
                            : 'View and restore deleted GESTPHAR items.' }}
                    </p>

                </div>

            </div>

            <button
                type="button"
                class="gp-trash-button"
                wire:click="reloadTrash"
                wire:loading.attr="disabled"
            >

                <x-heroicon-o-arrow-path />

                <span>
                    {{ $fr ? 'Actualiser' : 'Refresh' }}
                </span>

            </button>

        </header>

        {{-- ========================================
             02. STATISTIQUES
             ======================================== --}}

        <div class="gp-trash-stats">

            <button
                type="button"
                wire:click="resetFilters"
                class="gp-trash-stat gp-stat-primary"
            >

                <div class="gp-trash-stat-icon">
                    <x-heroicon-o-trash />
                </div>

                <div class="gp-trash-stat-value">
                    {{ $stats['total'] }}
                </div>

                <div class="gp-trash-stat-label">
                    {{ $fr ? 'Total supprimé' : 'Total deleted' }}
                </div>

            </button>

            <button
                type="button"
                wire:click="chooseModule('reviews')"
                class="gp-trash-stat gp-stat-amber"
            >

                <div class="gp-trash-stat-icon">
                    <x-heroicon-o-star />
                </div>

                <div class="gp-trash-stat-value">
                    {{ $modules['reviews']['total'] ?? 0 }}
                </div>

                <div class="gp-trash-stat-label">
                    {{ $fr ? 'Avis clients' : 'Reviews' }}
                </div>

            </button>

            <button
                type="button"
                wire:click="chooseModule('testimonials')"
                class="gp-trash-stat gp-stat-blue"
            >

                <div class="gp-trash-stat-icon">
                    <x-heroicon-o-chat-bubble-left-right />
                </div>

                <div class="gp-trash-stat-value">
                    {{ $modules['testimonials']['total'] ?? 0 }}
                </div>

                <div class="gp-trash-stat-label">
                    {{ $fr ? 'Témoignages' : 'Testimonials' }}
                </div>

            </button>

            <button
                type="button"
                wire:click="chooseModule('media')"
                class="gp-trash-stat gp-stat-green"
            >

                <div class="gp-trash-stat-icon">
                    <x-heroicon-o-photo />
                </div>

                <div class="gp-trash-stat-value">
                    {{ $modules['media']['total'] ?? 0 }}
                </div>

                <div class="gp-trash-stat-label">
                    {{ $fr ? 'Médias' : 'Media' }}
                </div>

            </button>

            <button type="button" wire:click="chooseModule('releases')" class="gp-trash-stat gp-stat-green">
                <div class="gp-trash-stat-value">{{ $modules['releases']['total'] ?? 0 }}</div>
                <div class="gp-trash-stat-label">{{ $fr ? 'Installateurs' : 'Installers' }}</div>
            </button>
            <button
                type="button"
                wire:click="chooseExpiration('expiring_soon')"
                class="gp-trash-stat gp-stat-orange"
            >

                <div class="gp-trash-stat-icon">
                    <x-heroicon-o-clock />
                </div>

                <div class="gp-trash-stat-value">
                    {{ $stats['expiring_soon'] }}
                </div>

                <div class="gp-trash-stat-label">
                    {{ $fr ? 'Expiration proche' : 'Expiring soon' }}
                </div>

            </button>

            <button
                type="button"
                wire:click="chooseExpiration('expired')"
                class="gp-trash-stat gp-stat-red"
            >

                <div class="gp-trash-stat-icon">
                    <x-heroicon-o-exclamation-circle />
                </div>

                <div class="gp-trash-stat-value">
                    {{ $stats['expired'] }}
                </div>

                <div class="gp-trash-stat-label">
                    {{ $fr ? 'Éléments expirés' : 'Expired items' }}
                </div>

            </button>

        </div>

        {{-- ========================================
             03. CONSERVATION
             ======================================== --}}

        <section class="gp-trash-retention">

            <div class="gp-trash-retention-icon">
                <x-heroicon-o-shield-check />
            </div>

            <div class="gp-trash-retention-content">

                <strong>
                    {{ $fr
                        ? 'Conservation des éléments supprimés'
                        : 'Deleted item retention' }}
                </strong>

                <p>
                    {{ $fr
                        ? 'Les éléments sont conservés pendant la durée configurée.'
                        : 'Items are retained for the configured period.' }}
                </p>

                <span class="gp-trash-cleanup-status">

                    {{ $stats['automatic_cleanup']
                        ? ($fr ? 'Nettoyage automatique actif' : 'Automatic cleanup enabled')
                        : ($fr ? 'Nettoyage automatique désactivé' : 'Automatic cleanup disabled') }}

                </span>

            </div>

            <div class="gp-trash-retention-days">

                <strong>
                    {{ $stats['retention_days'] }}
                </strong>

                <span>
                    {{ $fr ? 'jours' : 'days' }}
                </span>

            </div>

        </section>

        {{-- ========================================
             04. RECHERCHE ET FILTRES
             ======================================== --}}

        <section class="gp-trash-toolbar">

            <div class="gp-trash-search">

                <x-heroicon-o-magnifying-glass />

                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    maxlength="200"
                    aria-label="{{ $fr ? 'Rechercher' : 'Search' }}"
                    placeholder="{{ $fr
                        ? 'Rechercher un élément supprimé...'
                        : 'Search deleted items...' }}"
                >

            </div>

            <div class="gp-trash-filters">

                @foreach ([
                    'all' => $fr ? 'Tous' : 'All',
                    'reviews' => $fr ? 'Avis' : 'Reviews',
                    'testimonials' => $fr ? 'Témoignages' : 'Testimonials',
                    'media' => $fr ? 'Médias' : 'Media',
                ] as $key => $label)

                    <button
                        type="button"
                        wire:click="chooseModule('{{ $key }}')"
                        class="gp-trash-filter {{ $module === $key ? 'is-active' : '' }}"
                        aria-pressed="{{ $module === $key ? 'true' : 'false' }}"
                    >

                        {{ $label }}

                    </button>

                @endforeach

            </div>

            <div class="gp-trash-toolbar-bottom">

                <select
                    class="gp-trash-select"
                    aria-label="{{ $fr ? 'Expiration' : 'Expiration' }}"
                    wire:change="chooseExpiration($event.target.value)"
                >

                    @foreach ([
                        'all' => $fr ? 'Toutes les expirations' : 'All expiration states',
                        'active' => $fr ? 'Non expirés' : 'Not expired',
                        'expiring_soon' => $fr ? 'Expiration proche' : 'Expiring soon',
                        'expired' => $fr ? 'Expirés' : 'Expired',
                    ] as $key => $label)

                        <option
                            value="{{ $key }}"
                            @selected($expiration === $key)
                        >
                            {{ $label }}
                        </option>

                    @endforeach

                </select>

                <button
                    type="button"
                    class="gp-trash-button"
                    wire:click="resetFilters"
                >

                    <x-heroicon-o-funnel />

                    {{ $fr ? 'Réinitialiser' : 'Reset' }}

                </button>

                <button
                    type="button"
                    class="gp-trash-button {{ $selectionMode ? 'gp-button-primary' : '' }}"
                    wire:click="toggleSelectionMode"
                >

                    <x-heroicon-o-check-circle />

                    {{ $selectionMode
                        ? ($fr ? 'Terminer' : 'Done')
                        : ($fr ? 'Sélectionner' : 'Select') }}

                </button>

            </div>

        </section>

        {{-- ========================================
             05. SELECTION GROUPEE
             ======================================== --}}

        @if ($selectionMode)

            <section class="gp-trash-selection">

                <strong>
                    {{ $selectedCount }}
                    {{ $fr ? 'sélectionné(s)' : 'selected' }}
                </strong>

                <div class="gp-trash-selection-actions">

                    <button
                        type="button"
                        class="gp-trash-button"
                        wire:click="selectVisible"
                    >

                        {{ $fr ? 'Sélectionner la page' : 'Select page' }}

                    </button>

                    <button
                        type="button"
                        class="gp-trash-button"
                        wire:click="clearSelection"
                    >

                        {{ $fr ? 'Désélectionner' : 'Clear' }}

                    </button>

                    <button
                        type="button"
                        class="gp-trash-button gp-button-primary"
                        wire:click="restoreSelected"
                        wire:confirm="{{ $fr
                            ? 'Restaurer tous les éléments sélectionnés ?'
                            : 'Restore all selected items?' }}"
                        wire:loading.attr="disabled"
                        @disabled($selectedCount === 0)
                    >

                        <x-heroicon-o-arrow-uturn-left />

                        {{ $fr ? 'Restaurer la sélection' : 'Restore selected' }}

                    </button>

                    @if ($this->bulkPermanentDeletionAvailable)

                        @php
                            $maximumDeletionItems = app(
                                \App\Services\TrashDeletionService::class
                            )->maximumBulkItems();
                        @endphp

                        <button
                            type="button"
                            class="gp-trash-button gp-button-danger gp-trash-delete-bulk"
                            wire:click="openBulkDeletionConfirmation"
                            wire:loading.attr="disabled"
                            @disabled(
                                $selectedCount === 0
                                || $selectedCount > $maximumDeletionItems
                            )
                        >
                            <x-heroicon-o-trash />

                            <span>
                                {{ $fr
                                    ? 'Supprimer la sélection'
                                    : 'Delete selected' }}

                                ({{ $selectedCount }})
                            </span>
                        </button>

                        @if ($selectedCount > $maximumDeletionItems)

                            <p
                                class="gp-trash-delete-limit"
                                role="status"
                            >
                                {{ $fr
                                    ? 'Maximum autorisé :'
                                    : 'Maximum allowed:' }}

                                {{ $maximumDeletionItems }}

                                {{ $fr ? 'éléments.' : 'items.' }}
                            </p>

                        @endif

                    @endif

                </div>

            </section>

        @endif

        {{-- ========================================
             06. CHARGEMENT
             ======================================== --}}

        <div
            wire:loading.delay
            class="gp-trash-loading"
            role="status"
        >

            {{ $fr ? 'Chargement en cours...' : 'Loading...' }}

        </div>

        {{-- ========================================
             07. LISTE DES ELEMENTS
             ======================================== --}}

        <div class="gp-trash-results">

            <strong>

                {{ $records->total() }}

                {{ $fr ? 'élément(s)' : 'item(s)' }}

            </strong>

        </div>

        @if ($records->isEmpty())

            <section class="gp-trash-empty">

                <div class="gp-trash-empty-icon">
                    <x-heroicon-o-trash />
                </div>

                <h3>

                    {{ $stats['total'] === 0
                        ? ($fr ? 'La corbeille est vide' : 'Trash is empty')
                        : ($fr ? 'Aucun résultat' : 'No results') }}

                </h3>

                <p>

                    {{ $stats['total'] === 0
                        ? ($fr
                            ? 'Les éléments supprimés apparaîtront ici.'
                            : 'Deleted items will appear here.')
                        : ($fr
                            ? 'Essayez de modifier les filtres ou votre recherche.'
                            : 'Try changing your filters or search.') }}

                </p>

                @if ($stats['total'] > 0)

                    <button
                        type="button"
                        class="gp-trash-button"
                        wire:click="resetFilters"
                    >

                        {{ $fr ? 'Effacer les filtres' : 'Clear filters' }}

                    </button>

                @endif

            </section>

        @else

            <div class="gp-trash-grid">

                @foreach ($records as $item)

                    <article
                        wire:key="trash-{{ $item['key'] }}"
                        class="gp-trash-card {{ in_array($item['key'], $selected, true) ? 'is-selected' : '' }}"
                    >

                        <div class="gp-trash-card-top">

                            <span class="gp-trash-module">

                                <x-dynamic-component
                                    :component="$item['icon']"
                                />

                                {{ $item['singular_module'] }}

                            </span>

                            @if ($selectionMode)

                                <input
                                    type="checkbox"
                                    class="gp-trash-checkbox"
                                    aria-label="{{ $fr ? 'Sélectionner cet élément' : 'Select this item' }}"
                                    wire:change="setItemSelected('{{ $item['key'] }}', $event.target.checked)"
wire:loading.attr="disabled"
                                    @checked(in_array($item['key'], $selected, true))
                                >

                            @endif

                        </div>

                        <div class="gp-trash-preview">

                            @if ($item['preview_url'])

                                @if ($item['media_type'] === 'video')

                                    <video
                                        controls
                                        preload="none"
                                        playsinline
                                        src="{{ $item['preview_url'] }}"
                                    ></video>

                                @else

                                    <img
                                        src="{{ $item['preview_url'] }}"
                                        alt="{{ $item['title'] }}"
                                        loading="lazy"
                                        decoding="async"
                                    >

                                @endif

                            @else

                                <x-dynamic-component
                                    :component="$item['icon']"
                                />

                            @endif

                        </div>

                        <div class="gp-trash-card-body">

                            <h3>
                                {{ $item['title'] }}
                            </h3>

                            @if ($item['rating'] !== null)

                                <div class="gp-trash-rating">

                                    <x-heroicon-s-star />

                                    {{ $item['rating'] }}/5

                                </div>

                            @endif

                            <p class="gp-trash-card-description">

                                {{ \Illuminate\Support\Str::limit(
                                    $item['description'],
                                    110
                                ) }}

                            </p>

                            <div class="gp-trash-dates">

                                <span>
                                    {{ $fr ? 'Supprimé le' : 'Deleted on' }}
                                </span>

                                <strong>
                                    {{ $formatDate($item['deleted_at']) }}
                                </strong>

                                <span>
                                    {{ $fr ? 'Expiration' : 'Expiration' }}
                                </span>

                                <strong>
                                    {{ $formatDate($item['expires_at']) }}
                                </strong>

                            </div>

                            <span class="gp-trash-badge gp-badge-{{ $item['expiration_color'] }}">

                                <x-heroicon-o-clock />

                                {{ $item['expired']
                                    ? ($fr ? 'Expiré' : 'Expired')
                                    : $item['remaining_days'] . ($fr ? ' jours restants' : ' days remaining') }}

                            </span>

                        </div>

                        <div class="gp-trash-card-actions">

                            <button
                                type="button"
                                class="gp-trash-button"
                                wire:click="openDetails('{{ $item['resource'] }}', {{ (int) $item['id'] }})"
                            >

                                <x-heroicon-o-eye />

                                {{ $fr ? 'Consulter' : 'View' }}

                            </button>

                            <button
                                type="button"
                                class="gp-trash-button gp-button-primary"
                                wire:click="restoreItem('{{ $item['resource'] }}', {{ (int) $item['id'] }})"
                                wire:confirm="{{ $fr
                                    ? 'Restaurer cet élément ?'
                                    : 'Restore this item?' }}"
                                wire:loading.attr="disabled"
                            >

                                <x-heroicon-o-arrow-uturn-left />

                                {{ $fr ? 'Restaurer' : 'Restore' }}

                            </button>

                            {{-- GESTPHAR_DELETE_BUTTONS_E01_E02 --}}

                            @if ($this->permanentDeletionAvailable)

                                <button
                                    type="button"
                                    class="gp-trash-button gp-button-danger gp-trash-delete-card"
                                    wire:click="openDeletionConfirmation('{{ $item['resource'] }}', {{ (int) $item['id'] }})"
                                    wire:loading.attr="disabled"
                                >
                                    <x-heroicon-o-trash />

                                    <span>
                                        {{ $fr
                                            ? 'Supprimer définitivement'
                                            : 'Delete permanently' }}
                                    </span>
                                </button>

                            @endif

                        </div>

                    </article>

                @endforeach

            </div>

        @endif

        {{-- ========================================
             08. PAGINATION
             ======================================== --}}

        <footer class="gp-trash-pagination">

            <select
                class="gp-trash-select"
                aria-label="{{ $fr ? 'Éléments par page' : 'Items per page' }}"
                wire:change="changePerPage(Number($event.target.value))"
            >

                @foreach ([12, 24, 48] as $size)

                    <option
                        value="{{ $size }}"
                        @selected($perPage === $size)
                    >

                        {{ $size }}
                        {{ $fr ? 'par page' : 'per page' }}

                    </option>

                @endforeach

            </select>

            <div class="gp-trash-pagination-actions">

                <button
                    type="button"
                    class="gp-trash-button"
                    wire:click="previousPage"
                    @disabled($currentPage <= 1)
                >

                    <x-heroicon-o-chevron-left />

                </button>

                <span>

                    {{ $currentPage }}
                    /
                    {{ $records->lastPage() }}

                </span>

                <button
                    type="button"
                    class="gp-trash-button"
                    wire:click="nextPage"
                    @disabled($currentPage >= $records->lastPage())
                >

                    <x-heroicon-o-chevron-right />

                </button>

            </div>

        </footer>

        {{-- ========================================
             09. PANNEAU DE CONSULTATION
             ======================================== --}}

        @if ($detailsOpen && $details)

            <div
                class="gp-trash-overlay"
                x-data
                x-on:keydown.escape.window="$wire.closeDetails()"
            >

                <div
                    class="gp-trash-backdrop"
                    wire:click="closeDetails"
                    aria-hidden="true"
                ></div>

                <aside
                    class="gp-trash-details"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="gp-trash-details-title"
                    x-init="$nextTick(() => $refs.closeButton.focus())"
                >

                    <header class="gp-trash-details-header">

                        <div>

                            <span class="gp-trash-muted">

                                {{ $details['singular_module'] }}

                            </span>

                            <h2 id="gp-trash-details-title">

                                {{ $fr ? 'Détails de l’élément' : 'Item details' }}

                            </h2>

                        </div>

                        <button
                            type="button"
                            class="gp-trash-button"
                            wire:click="closeDetails"
                            x-ref="closeButton"
                            aria-label="{{ $fr ? 'Fermer' : 'Close' }}"
                        >

                            <x-heroicon-o-x-mark />

                        </button>

                    </header>

                    <div class="gp-trash-details-content">

                        @if ($details['preview_url'])

                            <div class="gp-trash-details-preview">

                                @if ($details['media_type'] === 'video')

                                    <video
                                        controls
                                        preload="metadata"
                                        playsinline
                                        src="{{ $details['preview_url'] }}"
                                    ></video>

                                @else

                                    <img
                                        src="{{ $details['preview_url'] }}"
                                        alt="{{ $details['title'] }}"
                                    >

                                @endif

                            </div>

                        @endif

                        <h3>

                            {{ $details['title'] }}

                        </h3>

                        <p class="gp-trash-full-description">

                            {{ $details['description'] }}

                        </p>

                        <dl class="gp-trash-detail-list">

                            <div>

                                <dt>ID</dt>

                                <dd>
                                    #{{ $details['id'] }}
                                </dd>

                            </div>

                            <div>

                                <dt>Module</dt>

                                <dd>
                                    {{ $details['module'] }}
                                </dd>

                            </div>

                            <div>

                                <dt>
                                    {{ $fr ? 'Date de suppression' : 'Deletion date' }}
                                </dt>

                                <dd>
                                    {{ $formatDate($details['deleted_at']) }}
                                </dd>

                            </div>

                            <div>

                                <dt>
                                    {{ $fr ? 'Date d’expiration' : 'Expiration date' }}
                                </dt>

                                <dd>
                                    {{ $formatDate($details['expires_at']) }}
                                </dd>

                            </div>

                            <div>

                                <dt>
                                    {{ $fr ? 'Jours restants' : 'Days remaining' }}
                                </dt>

                                <dd>
                                    {{ $details['remaining_days'] }}
                                </dd>

                            </div>

                        </dl>

                    </div>

                    <footer class="gp-trash-details-footer">

                        <button
                            type="button"
                            class="gp-trash-button gp-button-primary"
                            wire:click="restoreItem('{{ $details['resource'] }}', {{ (int) $details['id'] }})"
                            wire:confirm="{{ $fr
                                ? 'Confirmer la restauration de cet élément ?'
                                : 'Confirm restoration of this item?' }}"
                            wire:loading.attr="disabled"
                        >

                            <x-heroicon-o-arrow-uturn-left />

                            {{ $fr ? 'Restaurer cet élément' : 'Restore this item' }}

                        </button>

                        @if ($this->permanentDeletionAvailable)

                            <button
                                type="button"
                                class="gp-trash-button gp-button-danger"
                                wire:click="openDeletionConfirmation('{{ $details['resource'] }}', {{ (int) $details['id'] }})"
                                wire:loading.attr="disabled"
                            >
                                <x-heroicon-o-trash />

                                <span>
                                    {{ $fr
                                        ? 'Supprimer définitivement'
                                        : 'Delete permanently' }}
                                </span>
                            </button>

                        @endif

                        <button
                            type="button"
                            class="gp-trash-button"
                            wire:click="closeDetails"
                        >

                            {{ $fr ? 'Fermer' : 'Close' }}

                        </button>

                    </footer>

                </aside>

            </div>

        @endif

    </div>

    {{-- GESTPHAR_DELETE_MODAL_E03_E08 --}}
    @include('filament.pages.trash-deletion-confirmation')

</x-filament-panels::page>