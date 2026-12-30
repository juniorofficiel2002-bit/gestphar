@extends('layouts.app')

@section('content')

@php
    $legalFr = app()->getLocale() !== 'en';
@endphp

<main class="max-w-4xl mx-auto px-4 py-12">

    <a href="{{ route('gp.legal.index') }}"
       class="text-emerald-600 text-sm font-semibold">

        {{ $legalFr
            ? 'Toutes les informations lÃ©gales'
            : 'All legal information' }}

    </a>

    <article class="mt-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 md:p-10">

        <h1 class="text-3xl font-bold">
            {{ $document->title }}
        </h1>

        <p class="text-sm opacity-70 mt-3">

            Version {{ $document->version }}

            &middot;

            {{ $legalFr
                ? 'PubliÃ© le'
                : 'Published on' }}

            {{ $document->published_at->format('d/m/Y') }}

        </p>

        <div class="mt-8 leading-relaxed whitespace-pre-wrap break-words">{{ $document->content }}</div>

    </article>

</main>

@endsection