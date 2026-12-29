<x-filament-panels::page>

    @php
        $stats = $this->getStatistics();

        $quota = $stats['quota'];

        $characterPercentage = $quota['characters_limit'] > 0
            ? min(
                100,
                round(
                    $quota['characters_used']
                    / $quota['characters_limit'] * 100,
                    2
                )
            )
            : 0;

        $requestPercentage = $quota['requests_limit'] > 0
            ? min(
                100,
                round(
                    $quota['requests_used']
                    / $quota['requests_limit'] * 100,
                    2
                )
            )
            : 0;
    @endphp

    <div class="space-y-6">

        {{-- AVERTISSEMENT AVANT MIGRATION --}}

        @unless ($stats['available'])

            <x-filament::section>

                <div class="flex items-start gap-3 gp-flex-safe">

                    <x-filament::icon
                        icon="heroicon-o-exclamation-triangle"
                        class="h-6 w-6 text-warning-500"
                    />

                    <div>

                        <h3 class="font-semibold text-warning-600 dark:text-warning-400">

                            {{ tr('Migration en attente') }}

                        </h3>

                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">

                            {{ tr('Le moteur de traduction est préparé, mais sa table de stockage n’est pas encore disponible.') }}

                        </p>

                    </div>

                </div>

            </x-filament::section>

        @endunless


        {{-- STATISTIQUES PRINCIPALES --}}

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4 gp-break-content">

            <x-filament::section>

                <div class="space-y-2">

                    <x-filament::icon
                        icon="heroicon-o-document-text"
                        class="h-7 w-7 text-primary-500"
                    />

                    <p class="text-sm text-gray-500">

                        {{ tr('Textes français') }}

                    </p>

                    <p class="text-3xl font-bold">

                        {{ number_format($stats['catalog_total'], 0, ',', ' ') }}

                    </p>

                </div>

            </x-filament::section>


            <x-filament::section>

                <div class="space-y-2">

                    <x-filament::icon
                        icon="heroicon-o-language"
                        class="h-7 w-7 text-info-500"
                    />

                    <p class="text-sm text-gray-500">

                        {{ tr('Traductions enregistrées') }}

                    </p>

                    <p class="text-3xl font-bold">

                        {{ number_format($stats['total_translations'], 0, ',', ' ') }}

                    </p>

                </div>

            </x-filament::section>


            <x-filament::section>

                <div class="space-y-2">

                    <x-filament::icon
                        icon="heroicon-o-bolt"
                        class="h-7 w-7 text-warning-500"
                    />

                    <p class="text-sm text-gray-500">

                        {{ tr('Traductions automatiques') }}

                    </p>

                    <p class="text-3xl font-bold">

                        {{ number_format($stats['automatic_translations'], 0, ',', ' ') }}

                    </p>

                </div>

            </x-filament::section>


            <x-filament::section>

                <div class="space-y-2">

                    <x-filament::icon
                        icon="heroicon-o-pencil-square"
                        class="h-7 w-7 text-success-500"
                    />

                    <p class="text-sm text-gray-500">

                        {{ tr('Traductions manuelles') }}

                    </p>

                    <p class="text-3xl font-bold">

                        {{ number_format($stats['manual_translations'], 0, ',', ' ') }}

                    </p>

                </div>

            </x-filament::section>

        </div>


        {{-- CONFIGURATION DU MOTEUR --}}

        <x-filament::section>

            <x-slot name="heading">

                {{ tr('Configuration du moteur') }}

            </x-slot>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3 gp-break-content">

                <div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Traduction automatique') }}

                    </p>

                    <div class="mt-2">

                        <x-filament::badge
                            :color="$stats['enabled'] ? 'success' : 'warning'"
                        >

                            {{ $stats['enabled']
                                ? tr('Activée')
                                : tr('Désactivée') }}

                        </x-filament::badge>

                    </div>

                </div>


                <div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Fournisseur') }}

                    </p>

                    <p class="mt-2 font-semibold">

                        {{ ucfirst($stats['provider']) }}

                    </p>

                </div>


                <div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Clé API') }}

                    </p>

                    <div class="mt-2">

                        <x-filament::badge
                            :color="$stats['api_key_configured'] ? 'success' : 'danger'"
                        >

                            {{ $stats['api_key_configured']
                                ? tr('Configurée')
                                : tr('Non configurée') }}

                        </x-filament::badge>

                    </div>

                </div>


                <div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Langue source') }}

                    </p>

                    <p class="mt-2 font-semibold">

                        {{ $stats['supported_locales'][$stats['source_locale']]
                            ?? $stats['source_locale'] }}

                    </p>

                </div>


                <div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Traduction en arrière-plan') }}

                    </p>

                    <div class="mt-2">

                        <x-filament::badge
                            :color="config('translation.async') ? 'success' : 'gray'"
                        >

                            {{ config('translation.async')
                                ? tr('Activée')
                                : tr('Désactivée') }}

                        </x-filament::badge>

                    </div>

                </div>


                <div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Stockage des traductions') }}

                    </p>

                    <div class="mt-2">

                        <x-filament::badge
                            :color="$stats['available'] ? 'success' : 'warning'"
                        >

                            {{ $stats['available']
                                ? tr('Disponible')
                                : tr('En attente de migration') }}

                        </x-filament::badge>

                    </div>

                </div>

            </div>

        </x-filament::section>


        {{-- CONSOMMATION API --}}

        <x-filament::section>

            <x-slot name="heading">

                {{ tr('Consommation quotidienne') }}

            </x-slot>

            <x-slot name="description">

                {{ tr('Suivi des limites de traduction externe.') }}

                — {{ $quota['date'] }} UTC

            </x-slot>

            <div class="grid grid-cols-1 gap-8 md:grid-cols-2 gp-break-content">

                {{-- CARACTERES --}}

                <div class="space-y-3">

                    <div class="flex justify-between gap-2 gp-flex-safe">

                        <span class="font-medium">

                            {{ tr('Caractères utilisés') }}

                        </span>

                        <span class="text-sm">

                            {{ $quota['characters_used'] }}

                            /

                            {{ $quota['characters_limit'] }}

                        </span>

                    </div>

                    <div
                        class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $characterPercentage }}"
                        aria-label="{{ tr('Consommation de caractères') }}"
                    >

                        <div
                            class="h-full rounded-full bg-primary-500"
                            style="width: {{ $characterPercentage }}%"
                        ></div>

                    </div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Caractères disponibles : :count', [
                            'count' => $quota['characters_remaining'],
                        ]) }}

                    </p>

                </div>


                {{-- REQUETES --}}

                <div class="space-y-3">

                    <div class="flex justify-between gap-2 gp-flex-safe">

                        <span class="font-medium">

                            {{ tr('Requêtes utilisées') }}

                        </span>

                        <span class="text-sm">

                            {{ $quota['requests_used'] }}

                            /

                            {{ $quota['requests_limit'] }}

                        </span>

                    </div>

                    <div
                        class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $requestPercentage }}"
                        aria-label="{{ tr('Consommation de requêtes') }}"
                    >

                        <div
                            class="h-full rounded-full bg-info-500"
                            style="width: {{ $requestPercentage }}%"
                        ></div>

                    </div>

                    <p class="text-sm text-gray-500">

                        {{ tr('Requêtes disponibles : :count', [
                            'count' => $quota['requests_remaining'],
                        ]) }}

                    </p>

                </div>

            </div>

        </x-filament::section>


        {{-- COUVERTURE LINGUISTIQUE --}}

        <x-filament::section>

            <x-slot name="heading">

                {{ tr('Couverture linguistique') }}

            </x-slot>

            <div class="space-y-6">

                @forelse ($stats['languages'] as $locale => $language)

                    <div class="space-y-4">

                        <div class="flex flex-wrap items-center justify-between gap-3 gp-flex-safe">

                            <div>

                                <h3 class="text-lg font-semibold">

                                    {{ $language['label'] }}

                                </h3>

                                <p class="text-sm text-gray-500">

                                    {{ strtoupper($locale) }}

                                </p>

                            </div>

                            <x-filament::badge
                                :color="$language['coverage'] >= 100 ? 'success' : 'warning'"
                            >

                                {{ $language['coverage'] }} %

                            </x-filament::badge>

                        </div>


                        <div
                            class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                            role="progressbar"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $language['coverage'] }}"
                            aria-label="{{ tr('Couverture linguistique') }}"
                        >

                            <div
                                class="h-full rounded-full bg-success-500"
                                style="width: {{ $language['coverage'] }}%"
                            ></div>

                        </div>


                        <div class="grid grid-cols-2 gap-4 gp-break-content gp-narrow-grid">

                            <div>

                                <p class="text-sm text-gray-500">

                                    {{ tr('Disponibles') }}

                                </p>

                                <p class="text-xl font-semibold text-success-600">

                                    {{ $language['available'] }}

                                </p>

                            </div>


                            <div>

                                <p class="text-sm text-gray-500">

                                    {{ tr('Manquantes') }}

                                </p>

                                <p class="text-xl font-semibold text-warning-600">

                                    {{ $language['missing'] }}

                                </p>

                            </div>

                        </div>

                    </div>

                @empty

                    <p class="text-sm text-gray-500">

                        {{ tr('Aucune langue cible configurée.') }}

                    </p>

                @endforelse

            </div>

        </x-filament::section>


        {{-- TRADUCTIONS MANQUANTES --}}

        @foreach ($stats['languages'] as $locale => $language)

            <x-filament::section collapsible>

                <x-slot name="heading">

                    {{ tr('Traductions manquantes') }}

                    — {{ $language['label'] }}

                </x-slot>

                <x-slot name="description">

                    {{ tr('Aperçu des vingt premiers textes à traduire.') }}

                </x-slot>

                <div class="divide-y divide-gray-200 dark:divide-gray-700">

                    @forelse ($this->getMissingTexts($locale) as $text)

                        <div class="flex items-center justify-between gap-4 py-3 gp-flex-safe">

                            <p class="text-sm">

                                {{ $text }}

                            </p>

                            <x-filament::badge color="warning">

                                {{ tr('En attente') }}

                            </x-filament::badge>

                        </div>

                    @empty

                        <p class="py-3 text-sm text-success-600">

                            {{ tr('Toutes les traductions du catalogue sont disponibles.') }}

                        </p>

                    @endforelse

                </div>

            </x-filament::section>

        @endforeach

    </div>

</x-filament-panels::page>