@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
@php($fr = app()->getLocale() !== 'en')
<div class="max-w-4xl mx-auto px-4 py-8">
<h1 class="text-2xl font-bold mb-6">Notifications</h1>
<div class="bg-white dark:bg-gray-800 rounded-2xl p-6 space-y-4">
@if(collect($items)->contains(fn ($item) => !$item['read']))
<form method="POST" action="{{ route('client.notifications.read') }}">@csrf
<button class="underline text-sm" type="submit">{{ $fr ? 'Tout marquer comme lu' : 'Mark all as read' }}</button></form>
@endif
@forelse($items as $item)
<div class="flex flex-wrap items-center justify-between gap-2 gp-flex-safe">
<p class="{{ $item['read'] ? '' : 'font-bold' }}">{{ $fr ? $item['fr'] : $item['en'] }}</p>

<form method="POST" action="{{ route('client.notifications.read', ['id'=>$item['id']]) }}">@csrf
<button class="underline text-sm" type="submit">{{ $fr ? 'Voir les détails' : 'View details' }}</button></form>
</div>
@if(request()->query('detail') === $item['id'])
<div class="rounded-xl bg-gray-100 dark:bg-gray-700 p-4">{{ $fr ? $item['fr'] : $item['en'] }} — {{ $item['detail'] }}</div>
@endif
@empty
<p>{{ $fr ? 'Aucune notification.' : 'No notifications.' }}</p>
@endforelse
</div>

</div>
@endsection
