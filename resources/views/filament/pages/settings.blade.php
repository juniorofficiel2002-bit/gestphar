<x-filament-panels::page>

    <div class="space-y-6">

        {{-- =========================================
             EN-TÊTE PRINCIPAL
        ========================================== --}}

        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-br from-emerald-700
                    via-emerald-600 to-teal-700
                    p-6 sm:p-8 shadow-lg">

            <div class="absolute -right-10 -top-10
                        h-48 w-48 rounded-full
                        bg-white/10 blur-2xl">
            </div>

            <div class="relative z-10">

                <div class="flex flex-col gap-5
                            sm:flex-row sm:items-center
                            sm:justify-between">

                    <div>

                        <div class="mb-3 flex items-center gap-2">

                            <span class="rounded-full
                                         bg-white/20 px-3 py-1
                                         text-xs font-semibold
                                         text-white">

                                GESTPHAR ADMINISTRATION

                            </span>

                            <span class="rounded-full
                                         bg-emerald-400/20
                                         px-3 py-1 text-xs
                                         text-white">

                                Configuration

                            </span>

                        </div>

                        <h2 class="text-2xl sm:text-3xl
                                   font-bold text-white">

                            Centre de configuration

                        </h2>

                        <p class="mt-2 max-w-xl
                                  text-sm leading-6
                                  text-emerald-50">

                            Gérez l'identité, les fonctionnalités,
                            les tarifs, la sécurité et les services
                            de votre plateforme GESTPHAR.

                        </p>

                    </div>

                    <div class="flex h-16 w-16
                                shrink-0 items-center
                                justify-center rounded-2xl
                                bg-white/15
                                backdrop-blur-sm">

                        <x-filament::icon
                            icon="heroicon-o-cog-6-tooth"
                            class="h-9 w-9 text-white"
                        />

                    </div>

                </div>

            </div>

        </div>


        {{-- =========================================
             INDICATIONS DE CONFIGURATION
        ========================================== --}}

        <div class="grid grid-cols-1 gap-4
                    sm:grid-cols-2 lg:grid-cols-3">

            <div class="rounded-xl border
                        border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-900 p-5">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11
                                items-center justify-center
                                rounded-xl bg-emerald-100
                                dark:bg-emerald-500/10">

                        <x-filament::icon
                            icon="heroicon-o-adjustments-horizontal"
                            class="h-6 w-6 text-emerald-600"
                        />

                    </div>

                    <div>

                        <p class="text-sm font-semibold
                                  text-gray-950 dark:text-white">

                            Configuration

                        </p>

                        <p class="text-xs text-gray-500">

                            Paramètres généraux

                        </p>

                    </div>

                </div>

            </div>


            <div class="rounded-xl border
                        border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-900 p-5">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11
                                items-center justify-center
                                rounded-xl bg-blue-100
                                dark:bg-blue-500/10">

                        <x-filament::icon
                            icon="heroicon-o-language"
                            class="h-6 w-6 text-blue-600"
                        />

                    </div>

                    <div>

                        <p class="text-sm font-semibold
                                  text-gray-950 dark:text-white">

                            Multilingue

                        </p>

                        <p class="text-xs text-gray-500">

                            Français et anglais

                        </p>

                    </div>

                </div>

            </div>


            <div class="rounded-xl border
                        border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-900 p-5">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11
                                items-center justify-center
                                rounded-xl bg-amber-100
                                dark:bg-amber-500/10">

                        <x-filament::icon
                            icon="heroicon-o-shield-check"
                            class="h-6 w-6 text-amber-600"
                        />

                    </div>

                    <div>

                        <p class="text-sm font-semibold
                                  text-gray-950 dark:text-white">

                            Administration sécurisée

                        </p>

                        <p class="text-xs text-gray-500">

                            Accès réservé aux administrateurs

                        </p>

                    </div>

                </div>

            </div>

        </div>


        {{-- =========================================
             FORMULAIRE DES PARAMÈTRES
        ========================================== --}}

        <form wire:submit="save" class="space-y-6">

            <div class="rounded-2xl border
                        border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-900
                        p-4 sm:p-6 shadow-sm">

                {{ $this->form }}

            </div>


            {{-- =====================================
                 BARRE D'ENREGISTREMENT
            ====================================== --}}

            <div class="sticky bottom-3 z-20
                        rounded-2xl border
                        border-gray-200 dark:border-gray-700
                        bg-white/95 dark:bg-gray-900/95
                        backdrop-blur-lg
                        p-4 sm:px-6 shadow-lg">

                <div class="flex flex-col gap-4
                            sm:flex-row sm:items-center
                            sm:justify-between">

                    <div class="flex items-start gap-3">

                        <x-filament::icon
                            icon="heroicon-o-information-circle"
                            class="h-6 w-6 shrink-0
                                   text-emerald-600"
                        />

                        <div>

                            <p class="text-sm font-semibold
                                      text-gray-950 dark:text-white">

                                Modifications des paramètres

                            </p>

                            <p class="text-xs text-gray-500
                                      dark:text-gray-400">

                                Pensez à enregistrer vos modifications
                                avant de quitter cette page.

                            </p>

                        </div>

                    </div>


                    <x-filament::button
                        type="submit"
                        color="primary"
                        icon="heroicon-o-check-circle"
                        size="lg"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        class="w-full sm:w-auto"
                    >

                        <span wire:loading.remove wire:target="save">

                            Enregistrer les modifications

                        </span>

                        <span wire:loading wire:target="save">

                            Enregistrement en cours...

                        </span>

                    </x-filament::button>

                </div>

            </div>

        </form>

    </div>

</x-filament-panels::page>