<x-filament-panels::page>

    <form wire:submit="save" class="grid gap-y-6">

        {{ $this->form }}

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-t border-gray-200 dark:border-gray-700 pt-6">

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Enregistrez vos modifications pour mettre à jour
                les paramètres de GESTPHAR.
            </p>

            <x-filament::button
                type="submit"
                color="primary"
                icon="heroicon-o-check"
                size="lg"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span wire:loading.remove wire:target="save">
                    Enregistrer les paramètres
                </span>

                <span wire:loading wire:target="save">
                    Enregistrement en cours...
                </span>
            </x-filament::button>

        </div>

    </form>

</x-filament-panels::page>