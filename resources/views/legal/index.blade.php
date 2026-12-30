@extends('layouts.app')

@section('content')

@php
    $legalFr = app()->getLocale() !== 'en';
@endphp

<main class="max-w-5xl mx-auto px-4 py-12">

    <div class="mb-8">

        <span class="text-sm font-semibold text-emerald-600">
            GESTPHAR
        </span>

        <h1 class="text-3xl font-bold mt-2">
            {{ $legalFr
                ? 'Informations lÃ©gales et confidentialitÃ©'
                : 'Legal information and privacy' }}
        </h1>

        <p class="mt-3 opacity-75">
            {{ $legalFr
                ? 'Consultez les documents applicables Ã  votre utilisation de GESTPHAR.'
                : 'Review the documents applicable to your use of GESTPHAR.' }}
        </p>

    </div>

    <div class="grid gap-4 md:grid-cols-2">

        @forelse($documents as $document)

            <a href="{{ route('gp.legal.show', $document->type) }}"
               class="block rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 hover:border-emerald-500 transition-colors">

                <h2 class="font-semibold">
                    {{ $document->title }}
                </h2>

                <p class="text-sm opacity-70 mt-2">
                    Version {{ $document->version }}
                    &middot;
                    {{ $document->published_at->format('d/m/Y') }}
                </p>

            </a>

        @empty

            <p class="rounded-xl border p-5 opacity-75">
                {{ $legalFr
                    ? 'Les documents sont en cours de prÃ©paration et de validation.'
                    : 'The documents are being prepared and reviewed.' }}
            </p>

        @endforelse

    </div>

    <button type="button"
            data-cookie-action="customize"
            class="mt-8 text-emerald-600 font-semibold underline">

        {{ $legalFr
            ? 'GÃ©rer mes prÃ©fÃ©rences de confidentialitÃ©'
            : 'Manage my privacy preferences' }}

    </button>

</main>

@endsection