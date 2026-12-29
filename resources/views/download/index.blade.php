@extends('layouts.app')
@section('title', app()->getLocale() === 'en' ? 'Downloads' : 'Téléchargements')
@section('content')
@php($fr = app()->getLocale() !== 'en')
<div class="max-w-6xl mx-auto px-4 py-8 gp-wide-shell">
<section class="bg-emerald-800 text-white p-8 mb-6 rounded-3xl">
<h1 class="text-3xl font-bold">{{ $fr ? 'Mes téléchargements' : 'My downloads' }}</h1>
<p class="mt-2">{{ $fr ? 'Accédez aux installateurs officiels associés à vos achats.' : 'Access official installers associated with your purchases.' }}</p>
</section>
@forelse($orders as $order)
<section class="bg-white dark:bg-gray-800 p-6 mb-4 border border-emerald-100 dark:border-gray-700">
<p class="font-bold break-all">{{ $order->reference }}</p>
<a class="inline-block mt-4 bg-emerald-700 text-white rounded-xl px-5 py-3" href="{{ route('download.show', $order->reference) }}">{{ $fr ? 'Voir les versions autorisées' : 'View authorized versions' }}</a>
</section>
@empty
<section class="bg-white dark:bg-gray-800 p-6">{{ $fr ? 'Aucun achat avec une licence autorisée au téléchargement.' : 'No purchase with a license eligible for downloads.' }}</section>
@endforelse
</div>
@endsection
