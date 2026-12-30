@extends('layouts.app')

@section('title', app()->getLocale() === 'en'
    ? 'Support'
    : 'Messagerie')

@section('content')

@php
    $fr = app()->getLocale() !== 'en';

    $categories = [
        'general' => $fr ? 'Question générale' : 'General question',
        'payment' => $fr ? 'Paiement' : 'Payment',
        'license' => $fr ? 'Licence' : 'License',
        'installation' => 'Installation',
        'download' => $fr ? 'Téléchargement' : 'Download',
        'technical' => $fr ? 'Problème technique' : 'Technical issue',
    ];

    $statuses = [
        'open' => $fr ? 'Ouverte' : 'Open',
        'in_progress' => $fr ? 'En cours' : 'In progress',
        'resolved' => $fr ? 'Résolue' : 'Resolved',
        'closed' => $fr ? 'Fermée' : 'Closed',
    ];

    $inputClass = 'w-full rounded-xl border border-gray-200
        dark:border-gray-600 bg-white dark:bg-gray-900
        dark:text-white px-4 py-3 focus:ring-2
        focus:ring-primary outline-none';
@endphp

<div class="w-full min-w-0 px-2 sm:px-4 py-4">

    <section class="bg-white dark:bg-gray-800 rounded-3xl
                    border border-gray-100 dark:border-gray-700
                    p-5 sm:p-6 mb-5 shadow-sm">

        <span class="text-primary text-xs font-bold uppercase
                     tracking-widest">
            GESTPHAR SUPPORT
        </span>

        <h1 class="text-2xl sm:text-3xl font-extrabold
                   dark:text-white mt-3">

            {{ $fr ? 'Centre de messagerie' : 'Support center' }}

        </h1>

        <p class="text-gray-500 dark:text-gray-400 mt-3">

            {{ $fr
                ? 'Communiquez directement avec notre équipe et suivez vos demandes.'
                : 'Contact our team directly and track your requests.' }}

        </p>

    </section>

    @if(session('success'))

        <div role="status"
             class="bg-green-100 text-green-800
                    dark:bg-green-900/30 dark:text-green-300
                    p-4 rounded-xl mb-6">

            {{ session('success') }}

        </div>

    @endif

    @if($errors->any())

        <div role="alert"
             class="bg-red-100 text-red-800
                    dark:bg-red-900/30 dark:text-red-300
                    p-4 rounded-xl mb-6">

            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach

        </div>

    @endif

    <div class="grid lg:grid-cols-5 gap-4 gp-break-content">

        {{-- Nouvelle conversation --}}

        <section class="lg:col-span-2 bg-white dark:bg-gray-800
                        rounded-3xl border border-gray-100
                        dark:border-gray-700 p-6 h-fit">

            <h2 class="text-xl font-bold dark:text-white mb-6">

                {{ $fr ? 'Nouvelle demande' : 'New request' }}

            </h2>

            <form method="POST"
                  action="{{ route('support.store') }}"
                  class="space-y-5">

                @csrf

                <div>

                    <label for="subject"
                           class="block font-semibold text-sm mb-2">

                        {{ $fr ? 'Sujet' : 'Subject' }}

                    </label>

                    <input id="subject"
                           name="subject"
                           type="text"
                           required
                           maxlength="255"
                           value="{{ session('success') ? '' : old('subject') }}"
                           class="{{ $inputClass }}">

                </div>

                <div>

                    <label for="category"
                           class="block font-semibold text-sm mb-2">

                        {{ $fr ? 'Catégorie' : 'Category' }}

                    </label>

                    <select id="category"
                            name="category"
                            required
                            class="{{ $inputClass }}">

                        @foreach($categories as $value => $label)

                            <option value="{{ $value }}"
                                @selected(old('category') === $value)>

                                {{ $label }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div>

                    <label for="order_id"
                           class="block font-semibold text-sm mb-2">

                        {{ $fr
                            ? 'Commande associée (facultatif)'
                            : 'Related order (optional)' }}

                    </label>

                    <select id="order_id"
                            name="order_id"
                            class="{{ $inputClass }}">

                        <option value="">

                            {{ $fr
                                ? 'Aucune commande'
                                : 'No order' }}

                        </option>

                        @foreach($orders as $order)

                            <option value="{{ $order->id }}"
                                @selected(old('order_id') == $order->id)>

                                {{ $order->reference }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div>

                    <label for="message"
                           class="block font-semibold text-sm mb-2">

                        Message

                    </label>

                    <textarea id="message"
                              name="message"
                              rows="6"
                              maxlength="5000"
                              required
                              class="{{ $inputClass }}">{{ session('success') ? '' : old('message') }}</textarea>

                    <p class="text-xs text-gray-500 mt-2">

                        {{ $fr
                            ? 'Ne communiquez jamais votre mot de passe, vos codes de sécurité ou des données de patients.'
                            : 'Never share passwords, security codes or patient data.' }}

                    </p>

                </div>

                <button type="submit"
                        class="w-full bg-primary hover:bg-secondary
                               text-white font-bold py-4 rounded-xl
                               transition">

                    {{ $fr
                        ? 'Envoyer ma demande'
                        : 'Send request' }}

                </button>

            </form>

        </section>

        {{-- Historique --}}

        <section class="lg:col-span-3">

            <h2 class="text-xl font-bold dark:text-white mb-5">

                {{ $fr
                    ? 'Mes conversations'
                    : 'My conversations' }}

            </h2>

            <div class="mb-4">
    <input type="search"
           id="gp-conversations-search"
           aria-label="{{ $fr ? 'Rechercher une conversation' : 'Search conversations' }}"
           placeholder="{{ $fr ? 'Rechercher une conversation' : 'Search conversations' }}"
           class="{{ $inputClass }}">
</div>

<div class="space-y-3">

                @forelse($conversations as $conversation)

                    <a href="{{ route(
                        'support.show',
                        $conversation->reference
                    ) }}"
                       data-gp-conversation-card class="block bg-white dark:bg-gray-800
                              border border-gray-100
                              dark:border-gray-700 rounded-2xl
                              p-5 hover:border-primary transition">

                        <div class="flex flex-wrap justify-between
                                    items-center gap-3 mb-3 gp-flex-safe">

                            <span class="text-xs font-bold text-primary">

                                {{ $conversation->reference }}

                            </span>

                            <span class="text-xs px-3 py-1 rounded-full
                                {{ match($conversation->status) {
                                    'open' => 'bg-blue-100 text-blue-700',
                                    'in_progress' => 'bg-amber-100 text-amber-700',
                                    'resolved' => 'bg-green-100 text-green-700',
                                    default => 'bg-gray-100 text-gray-600',
                                } }}">

                                {{ $statuses[$conversation->status]
                                    ?? $conversation->status }}

                            </span>

                        </div>

                        <img class="w-10 h-10 rounded-full object-contain" src="{{ \App\Models\Setting::portalImage('site_logo_url') }}" alt="">
                        <h3 class="font-bold dark:text-white
                                   break-words">

                            GESTPHAR

                        </h3>
                        <p class="text-sm">{{ $conversation->subject }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ $conversation->latestMessage?->message }}</p>

                        <div class="flex flex-wrap items-center
                                    justify-between gap-3 mt-4 gp-flex-safe">

                            <span class="text-xs text-gray-500">

                                {{ $conversation->last_message_at
                                    ?->format('d/m/Y H:i') }}

                            </span>

                            @if($conversation->unread_for_client_count > 0)

                                <span class="bg-primary text-white
                                             px-3 py-1 rounded-full
                                             text-xs font-bold">

                                    {{ $conversation->unread_for_client_count }}

                                    {{ $fr ? 'Non lu(s)' : 'Unread' }}

                                </span>

                            @endif

                        </div>

                    </a>

                @empty

                    <div class="bg-white dark:bg-gray-800
                                rounded-3xl p-10 text-center
                                border border-gray-100
                                dark:border-gray-700">

                        <h3 class="font-bold dark:text-white mb-3">

                            {{ $fr
                                ? 'Aucune conversation'
                                : 'No conversations' }}

                        </h3>

                        <p class="text-sm text-gray-500">

                            {{ $fr
                                ? 'Créez votre première demande pour contacter notre équipe.'
                                : 'Create your first request to contact our team.' }}

                        </p>

                    </div>

                @endforelse

            </div>

            <div class="mt-6">

                {{ $conversations->links() }}

            </div>

        </section>

    </div>

</div>


<script>
(() => {
    const search = document.getElementById(
        'gp-conversations-search'
    );

    if (!search) return;

    search.addEventListener('input', () => {

        const query = search.value.trim().toLowerCase();

        document.querySelectorAll(
            '[data-gp-conversation-card]'
        ).forEach(card => {
            card.hidden = !card.textContent
                .toLowerCase()
                .includes(query);
        });
    });
})();
</script>

@endsection