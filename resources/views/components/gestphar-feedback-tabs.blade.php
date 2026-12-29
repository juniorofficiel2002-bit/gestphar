@props([
    'active' => 'reviews',
])

@php

    $tabs = \App\Filament\Support\FeedbackNavigation::tabs();

@endphp

@if (count($tabs) > 0)

    <x-filament::tabs
        :label="\App\Filament\Support\FeedbackNavigation::title()"
    >

        @foreach ($tabs as $tab)

            <x-filament::tabs.item

                tag="a"

                :href="$tab['url']"

                :active="$active === $tab['key']"

                :icon="$tab['icon']"

            >

                {{ $tab['label'] }}

            </x-filament::tabs.item>

        @endforeach

    </x-filament::tabs>

@endif