@extends('layouts.app')

@section('title', $conversation->subject)

@section('content')

@php
    $fr = app()->getLocale() !== 'en';

    $statuses = [
        'open' => $fr ? 'Ouverte' : 'Open',
        'in_progress' => $fr ? 'En cours' : 'In progress',
        'resolved' => $fr ? 'Résolue' : 'Resolved',
        'closed' => $fr ? 'Fermée' : 'Closed',
    ];
@endphp

<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10">

    <a href="{{ route('support.index') }}"
       class="inline-flex text-primary font-bold text-sm mb-6">

        {{ $fr
            ? '← Toutes mes conversations'
            : '← All my conversations' }}

    </a>

    <section class="bg-white dark:bg-gray-800 rounded-3xl
                    border border-gray-100 dark:border-gray-700
                    overflow-hidden shadow-sm">

        <header class="p-6 border-b border-gray-100
                       dark:border-gray-700">

            <div class="flex flex-wrap items-center
                        justify-between gap-3 mb-3">

                <span class="text-primary font-bold text-sm">

                    {{ $conversation->reference }}

                </span>

                <span class="px-3 py-1 rounded-full
                             bg-primary/10 text-primary
                             text-xs font-bold">

                    {{ $statuses[$conversation->status]
                        ?? $conversation->status }}

                </span>

            </div>

            <h1 class="text-2xl font-extrabold dark:text-white
                       break-words">

                {{ $conversation->subject }}

            </h1>

            <p class="text-xs text-gray-500 mt-3">

                {{ $fr ? 'Créée le' : 'Created on' }}

                {{ $conversation->created_at->format('d/m/Y H:i') }}

            </p>

        </header>

        @if(session('success'))

            <div role="status"
                 class="m-5 p-4 rounded-xl bg-green-100
                        text-green-800 dark:bg-green-900/30
                        dark:text-green-300">

                {{ session('success') }}

            </div>

        @endif

        @if($errors->any())

            <div role="alert"
                 class="m-5 p-4 rounded-xl bg-red-100
                        text-red-800 dark:bg-red-900/30
                        dark:text-red-300">

                @foreach($errors->all() as $error)

                    <p>{{ $error }}</p>

                @endforeach

            </div>

        @endif

        <div class="p-6 bg-slate-50 dark:bg-gray-900/50
                    space-y-6 min-h-[300px]">

            @foreach($messages->getCollection()->reverse() as $message)

                <div class="flex
                    {{ $message->isFromAdmin()
                        ? 'justify-start'
                        : 'justify-end' }}">

                    <div class="max-w-[90%] sm:max-w-[80%]">

                        <p class="text-xs font-semibold
                                  text-gray-500 mb-2">

                            {{ $message->isFromAdmin()
                                ? 'Support GESTPHAR'
                                : ($fr ? 'Vous' : 'You') }}

                        </p>

                        <div class="rounded-2xl p-4 text-sm
                                    leading-relaxed
                                    whitespace-pre-wrap break-words
                            {{ $message->isFromAdmin()
                                ? 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 dark:text-white'
                                : 'bg-emerald-700 text-white' }}">{{ $message->message }}</div>

                        <p class="text-xs text-gray-500 mt-2">

                            {{ $message->created_at
                                ->format('d/m/Y H:i') }}

                        </p>

                    </div>

                </div>

            @endforeach

        </div>

        <div class="px-6 py-4">

            {{ $messages->links() }}

        </div>

        <div class="p-6 border-t border-gray-100
                    dark:border-gray-700">

            @if($conversation->canReceiveMessages())

                <form method="POST"
                      action="{{ route(
                          'support.reply',
                          $conversation->reference
                      ) }}">

                    @csrf

                    <label for="message"
                           class="block font-bold text-sm mb-3">

                        {{ $fr
                            ? 'Votre réponse'
                            : 'Your reply' }}

                    </label>

                    <textarea id="message"
                              name="message"
                              rows="4"
                              required
                              minlength="2"
                              maxlength="5000"
                              class="w-full rounded-xl border
                                     border-gray-200
                                     dark:border-gray-600
                                     bg-white dark:bg-gray-900
                                     dark:text-white p-4
                                     outline-none
                                     focus:ring-2
                                     focus:ring-primary">{{ old('message') }}</textarea>

                    <p class="text-xs text-gray-500 mt-2">

                        {{ $fr
                            ? 'Ne partagez pas de données confidentielles.'
                            : 'Do not share confidential data.' }}

                    </p>

                    <button type="submit"
                            class="mt-4 bg-primary hover:bg-secondary
                                   text-white font-bold
                                   px-6 py-3 rounded-xl">

                        {{ $fr ? 'Envoyer' : 'Send' }}

                    </button>

                </form>

            @else

                <div class="p-4 rounded-xl bg-gray-100
                            dark:bg-gray-700 text-sm">

                    {{ $fr
                        ? 'Cette conversation est terminée. Vous pouvez la rouvrir si nécessaire.'
                        : 'This conversation has ended. You may reopen it if needed.' }}

                </div>

            @endif

            <div class="mt-6 pt-5 border-t border-gray-100
                        dark:border-gray-700">

                @if($conversation->canReceiveMessages())

                    <form method="POST"
                          action="{{ route(
                              'support.close',
                              $conversation->reference
                          ) }}">

                        @csrf

                        <button type="submit"
                                class="text-red-600
                                       dark:text-red-400
                                       text-sm font-semibold">

                            {{ $fr
                                ? 'Fermer la conversation'
                                : 'Close conversation' }}

                        </button>

                    </form>

                @else

                    <form method="POST"
                          action="{{ route(
                              'support.reopen',
                              $conversation->reference
                          ) }}">

                        @csrf

                        <button type="submit"
                                class="text-primary
                                       text-sm font-bold">

                            {{ $fr
                                ? 'Rouvrir la conversation'
                                : 'Reopen conversation' }}

                        </button>

                    </form>

                @endif

            </div>

        </div>

    </section>

</div>

@endsection