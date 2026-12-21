@extends('layouts.app')

@section('title', app()->getLocale() === 'en'
    ? 'My recovered purchases'
    : 'Mes achats récupérés')

@section('content')

@php
    $isFrench = app()->getLocale() !== 'en';
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">

    <div class="flex flex-col sm:flex-row sm:items-center
                justify-between gap-5 mb-8">

        <div>

            <div class="flex items-center gap-3 mb-4">

                <img src="{{ asset('images/logo.png') }}"
                     alt="GESTPHAR"
                     class="w-12 h-12 object-contain">

                <span class="text-xl font-extrabold
                             text-slate-900 dark:text-white">
                    GESTPHAR
                </span>

            </div>

            <h1 class="text-2xl sm:text-4xl font-extrabold
                       text-slate-900 dark:text-white mb-3">

                {{ $isFrench
                    ? 'Mes achats récupérés'
                    : 'My recovered purchases' }}

            </h1>

            <p class="text-sm text-gray-500 dark:text-gray-400">

                {{ $isFrench
                    ? 'Retrouvez vos commandes et accédez aux services disponibles.'
                    : 'View your orders and access available services.' }}

            </p>

        </div>

        <div class="self-start bg-primary/10 text-primary
                    rounded-2xl px-5 py-3">

            <span class="text-2xl font-extrabold">
                {{ $orders->count() }}
            </span>

            <span class="ml-2 text-sm font-semibold">

                {{ $isFrench ? 'Commande(s)' : 'Order(s)' }}

            </span>

        </div>

    </div>

    <div class="mb-8 p-5 rounded-2xl bg-emerald-50
                dark:bg-emerald-900/20 border border-emerald-200
                dark:border-emerald-800">

        <p class="text-sm font-semibold text-emerald-700
                  dark:text-emerald-400">

            {{ $isFrench
                ? 'Votre adresse e-mail a été vérifiée.'
                : 'Your email address has been verified.' }}

        </p>

        <p class="text-xs mt-2 text-emerald-700 dark:text-emerald-400">

            {{ $isFrench
                ? 'Votre autorisation temporaire est valable pendant 30 minutes à compter de la confirmation.'
                : 'Your temporary authorization is valid for 30 minutes from confirmation.' }}

        </p>

    </div>

    @forelse($orders as $order)

        @php
            $statusLabel = match ($order->status) {
                'paid' => $isFrench ? 'Payé' : 'Paid',
                'pending' => $isFrench ? 'En attente' : 'Pending',
                'failed' => $isFrench ? 'Échoué' : 'Failed',
                'blocked' => $isFrench ? 'Bloqué' : 'Blocked',
                default => $isFrench ? 'Indéterminé' : 'Unknown',
            };

            $statusClass = match ($order->status) {
                'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                default => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            };

            $decimals = floor((float) $order->amount)
                === (float) $order->amount ? 0 : 2;
        @endphp

        <article class="mb-5 bg-white dark:bg-gray-800
                        border border-slate-200 dark:border-gray-700
                        rounded-3xl p-6 sm:p-8 shadow-sm">

            <div class="flex flex-wrap items-center
                        justify-between gap-4 mb-6">

                <div>

                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                        {{ __('messages.ref') }}
                    </p>

                    <h2 class="font-mono font-bold text-slate-900
                               dark:text-white break-all">

                        {{ $order->reference }}

                    </h2>

                </div>

                <span class="px-4 py-2 rounded-full
                             text-xs font-bold {{ $statusClass }}">

                    {{ $statusLabel }}

                </span>

            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

                <div class="bg-slate-50 dark:bg-gray-900/60
                            rounded-xl p-4">

                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                        {{ __('messages.date') }}
                    </p>

                    <p class="font-semibold text-slate-900 dark:text-white">

                        {{ $order->created_at?->format(
                            $isFrench ? 'd/m/Y' : 'm/d/Y'
                        ) }}

                    </p>

                </div>

                <div class="bg-slate-50 dark:bg-gray-900/60
                            rounded-xl p-4">

                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">

                        {{ $isFrench ? 'Montant' : 'Amount' }}

                    </p>

                    <p class="font-extrabold text-primary">

                        {{ number_format(
                            (float) $order->amount,
                            $decimals,
                            $isFrench ? ',' : '.',
                            $isFrench ? ' ' : ','
                        ) }}

                        {{ $order->currency }}

                    </p>

                </div>

                <div class="bg-slate-50 dark:bg-gray-900/60
                            rounded-xl p-4">

                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">

                        {{ $isFrench ? 'Licence' : 'License' }}

                    </p>

                    <p class="font-semibold text-slate-900 dark:text-white">

                        @if($order->isPaid() && $order->license)

                            {{ $isFrench ? 'Disponible' : 'Available' }}

                        @elseif($order->status === 'blocked')

                            {{ $isFrench ? 'Bloquée' : 'Blocked' }}

                        @else

                            {{ $isFrench ? 'Indisponible' : 'Unavailable' }}

                        @endif

                    </p>

                </div>

            </div>

            <div class="flex flex-col sm:flex-row flex-wrap gap-3">

                <a href="{{ route('checkout.success', $order->reference) }}"
                   class="px-5 py-3 rounded-xl text-center
                          bg-primary text-white font-semibold text-sm
                          hover:bg-secondary transition">

                    {{ $isFrench
                        ? 'Consulter ma commande'
                        : 'View my order' }}

                </a>

                @if($order->isPaid())

                    <a href="{{ route('checkout.receipt', $order->reference) }}"
                       class="px-5 py-3 rounded-xl text-center
                              border border-slate-200 dark:border-gray-600
                              text-slate-700 dark:text-gray-200
                              font-semibold text-sm hover:border-primary">

                        {{ $isFrench ? 'Reçu PDF' : 'PDF receipt' }}

                    </a>

                    @if($order->license)

                        <a href="{{ route('download.show', $order->reference) }}"
                           class="px-5 py-3 rounded-xl text-center
                                  border border-primary/30 text-primary
                                  font-semibold text-sm hover:bg-primary/10">

                            {{ __('messages.download') }}

                        </a>

                    @endif

                @endif

            </div>

        </article>

    @empty

        <div class="bg-white dark:bg-gray-800 rounded-3xl
                    border border-slate-200 dark:border-gray-700
                    p-12 text-center">

            <p class="text-gray-500 dark:text-gray-400">

                {{ $isFrench
                    ? 'Aucune commande accessible pour le moment.'
                    : 'No accessible orders at the moment.' }}

            </p>

        </div>

    @endforelse

    <div class="mt-8 flex flex-wrap items-center justify-center gap-5">

        <a href="{{ route('home') }}"
           class="text-sm font-semibold text-gray-500
                  dark:text-gray-400 hover:text-primary">

            {{ $isFrench ? 'Retour à l’accueil' : 'Back to homepage' }}

        </a>

        @auth

            <a href="{{ route('dashboard') }}"
               class="text-sm font-bold text-primary hover:underline">

                {{ __('messages.dashboard') }}

            </a>

        @endauth

    </div>

</div>

@endsection