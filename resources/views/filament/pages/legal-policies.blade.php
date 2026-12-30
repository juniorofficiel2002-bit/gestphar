<x-filament-panels::page>

    @if(!$installed)

        <div class="rounded-xl border p-6">
            La migration des documents juridiques doit Ãªtre exÃ©cutÃ©e.
        </div>

    @else

        <div class="grid gap-4 md:grid-cols-3">

            <x-filament::section>

                <p class="text-sm opacity-70">
                    Versions enregistrÃ©es
                </p>

                <p class="text-2xl font-bold">
                    {{ $documents->count() }}
                </p>

            </x-filament::section>

            <x-filament::section>

                <p class="text-sm opacity-70">
                    Acceptations enregistrÃ©es
                </p>

                <p class="text-2xl font-bold">
                    {{ $acceptanceCount }}
                </p>

            </x-filament::section>

            <x-filament::section>

                <p class="text-sm opacity-70">
                    Acceptations obligatoires
                </p>

                <p class="font-semibold">
                    {{ $enabled ? 'ActivÃ©es' : 'En prÃ©paration' }}
                </p>

            </x-filament::section>

        </div>

        <x-filament::section>

            <x-slot name="heading">
                Gestion des documents juridiques
            </x-slot>

            <p class="text-sm opacity-75">
                Une publication crÃ©e une nouvelle version.
                Les anciennes versions et les acceptations
                prÃ©cÃ©dentes sont conservÃ©es.
            </p>

            <div class="grid gap-4 md:grid-cols-2 mt-5">

                <label>

                    <span class="block mb-2 text-sm font-medium">
                        Document
                    </span>

                    <select wire:model="type"
                            class="w-full rounded-xl border-gray-300 dark:bg-gray-900">

                        @foreach(config('gestphar_legal.types') as $key => $labels)

                            <option value="{{ $key }}">
                                {{ $labels['fr'] }}
                            </option>

                        @endforeach

                    </select>

                </label>

                <label>

                    <span class="block mb-2 text-sm font-medium">
                        Langue
                    </span>

                    <select wire:model="locale"
                            class="w-full rounded-xl border-gray-300 dark:bg-gray-900">

                        <option value="fr">FranÃ§ais</option>
                        <option value="en">English</option>

                    </select>

                </label>

            </div>

            <div class="mt-4">

                <x-filament::button
                    wire:click="loadCurrent"
                    color="gray">

                    Charger la version actuelle

                </x-filament::button>

            </div>

            <form wire:submit="publish"
                  class="space-y-5 mt-6">

                <label class="block">

                    <span class="block mb-2 text-sm font-medium">
                        Titre
                    </span>

                    <input type="text"
                           wire:model="documentTitle"
                           required
                           class="w-full rounded-xl border-gray-300 dark:bg-gray-900">

                    @error('documentTitle')
                        <p class="text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror

                </label>

                <label class="block">

                    <span class="block mb-2 text-sm font-medium">
                        Contenu du document
                    </span>

                    <textarea wire:model="content"
                              rows="18"
                              required
                              class="w-full rounded-xl border-gray-300 dark:bg-gray-900"></textarea>

                    @error('content')
                        <p class="text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror

                </label>

                <label class="flex items-start gap-3">

                    <input type="checkbox"
                           wire:model="reviewed">

                    <span class="text-sm">
                        Je confirme avoir vÃ©rifiÃ© les informations,
                        les engagements et la conformitÃ© du document.
                    </span>

                </label>

                @error('reviewed')
                    <p class="text-sm text-danger-600">
                        {{ $message }}
                    </p>
                @enderror

                <label class="block">

                    <span class="block mb-2 text-sm font-medium">
                        Confirmation du mot de passe administratif
                    </span>

                    <input type="password"
                           wire:model="password"
                           autocomplete="current-password"
                           class="w-full rounded-xl border-gray-300 dark:bg-gray-900">

                    @error('password')
                        <p class="text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror

                </label>

                <x-filament::button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="publish">

                    Publier une nouvelle version

                </x-filament::button>

                @unless($enabled)

                    <x-filament::button
                        type="button"
                        color="warning"
                        wire:click="enableAcceptance"
                        wire:loading.attr="disabled">

                        Activer les acceptations obligatoires

                    </x-filament::button>

                @endunless

            </form>

        </x-filament::section>

        <x-filament::section>

            <x-slot name="heading">
                Historique des publications
            </x-slot>

            <div class="overflow-x-auto">

                <table class="w-full text-sm">

                    <thead>

                        <tr class="text-left">

                            <th class="p-3">Document</th>
                            <th class="p-3">Langue</th>
                            <th class="p-3">Version</th>
                            <th class="p-3">Publication</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($documents as $document)

                            <tr class="border-t">

                                <td class="p-3">
                                    {{ $document->title }}
                                </td>

                                <td class="p-3">
                                    {{ strtoupper($document->locale) }}
                                </td>

                                <td class="p-3">
                                    {{ $document->version }}
                                </td>

                                <td class="p-3">
                                    {{ $document->published_at?->format('d/m/Y H:i') }}
                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="4" class="p-5 opacity-70">
                                    Aucun document publiÃ©.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </x-filament::section>

    @endif

</x-filament-panels::page>