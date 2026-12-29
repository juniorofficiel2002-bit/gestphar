<x-filament-panels::page>
<form wire:submit="save" class="space-y-6">
<p>{{ app()->getLocale()==='en' ? 'Empty fields are hidden. Legal texts are published as plain text.' : 'Les champs vides sont masqués. Les textes légaux sont publiés en texte simple.' }}</p>
@foreach (\App\Filament\Pages\FooterSettings::fields() as $key=>$labels)
<div class="space-y-1"><label for="footer-{{ $key }}">{{ $labels[app()->getLocale()==='en'?1:0] }}</label>
@if(str_contains($key,'_'))
<textarea id="footer-{{ $key }}" wire:model="data.{{ $key }}" rows="4" class="block w-full rounded-lg border-gray-300 dark:bg-gray-900"></textarea>
@else
<input id="footer-{{ $key }}" wire:model="data.{{ $key }}" class="block w-full rounded-lg border-gray-300 dark:bg-gray-900" />
@endif
@error('data.'.$key)<p class="text-danger-600">{{ $message }}</p>@enderror
</div>
@endforeach
<x-filament::button type="submit">{{ app()->getLocale()==='en'?'Save':'Enregistrer' }}</x-filament::button>
</form>
</x-filament-panels::page>
