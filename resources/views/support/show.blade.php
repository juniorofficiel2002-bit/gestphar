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

<div class="gp-messenger-shell grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)] gap-3 w-full min-w-0 px-2 sm:px-4 py-3">
    <aside class="gp-messenger-sidebar rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 lg:overflow-y-auto lg:max-h-[85dvh]">
        <a class="block font-bold text-primary mb-3" href="{{ route('support.index') }}">{{ $fr ? 'Nouvelle conversation / Toutes' : 'New conversation / All' }}</a>
        <input id="gp-thread-search" type="search" class="w-full rounded-xl border p-2 dark:bg-gray-900" placeholder="{{ $fr ? 'Rechercher' : 'Search' }}" aria-label="{{ $fr ? 'Rechercher' : 'Search' }}">
        @foreach($threads as $thread)
            <a data-gp-thread class="flex gap-3 items-center p-3 mt-2 rounded-xl {{ $thread->id === $conversation->id ? 'bg-emerald-100 dark:bg-emerald-900' : 'hover:bg-gray-100 dark:hover:bg-gray-700' }}" href="{{ route('support.show', $thread->reference) }}">
                <img class="w-10 h-10 rounded-full object-contain shrink-0" src="{{ \App\Models\Setting::portalImage('site_logo_url') }}" alt="">
                <span class="min-w-0 flex-1"><strong class="block">GESTPHAR</strong><span class="block truncate text-xs">{{ $thread->subject }}</span><span class="block truncate text-xs text-gray-500">{{ $thread->latestMessage?->message }}</span></span>
                @if($thread->unread_for_client_count)<span class="text-xs font-bold text-primary">{{ $thread->unread_for_client_count }}</span>@endif
            </a>
        @endforeach
    </aside>

    

    <section class="gp-messenger-conversation bg-white dark:bg-gray-800 rounded-2xl
                    border border-gray-100 dark:border-gray-700
                    overflow-hidden shadow-sm flex flex-col gp-flex-safe" >

        <div class="lg:hidden px-4 pt-4">
    <a href="{{ route('support.index') }}"
       class="inline-flex items-center gap-2 text-sm font-semibold text-primary">
        <svg class="w-5 h-5" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="1.8" aria-hidden="true">
            <path d="m15 18-6-6 6-6"/>
        </svg>
        {{ $fr ? 'Conversations' : 'Conversations' }}
    </a>
</div>

<header class="p-3 sm:p-4 border-b border-gray-100
                       dark:border-gray-700">

            <div class="flex flex-wrap items-center
                        justify-between gap-3 mb-3 gp-flex-safe">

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

            <h1 class="text-lg sm:text-xl font-extrabold dark:text-white
                       break-words">

                GESTPHAR
            </h1>
            <p class="text-sm text-gray-500">{{ $conversation->subject }}</p>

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

        <div id="gp-chat-history"
data-gp-progressive-history
data-history-url="{{ route('support.history', $conversation->reference) }}"
data-history-locale="{{ app()->getLocale() }}" style="overscroll-behavior: contain; overflow-wrap: anywhere" class="p-6 bg-slate-50 dark:bg-gray-900/50
                    space-y-3 flex-1 min-h-[180px] overflow-y-auto gp-flex-safe">

            @foreach($messages->getCollection()->reverse() as $message)

                <div data-gp-message-id="{{ $message->id }}" class="flex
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

@foreach($message->attachments as $attachment)

    @if(in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true))

        <a href="{{ route('support.attachment.download', $attachment) }}"
           class="block mt-3 overflow-hidden rounded-xl">

            <img
                src="{{ route('support.attachment.preview', $attachment) }}"
                alt="{{ $attachment->original_name }}"
                loading="lazy"
                decoding="async"
                width="320"
                height="240"
                class="block w-full max-w-xs rounded-xl object-contain bg-slate-100 dark:bg-gray-900"
                style="max-height: 240px; aspect-ratio: 4 / 3;"
            >

        </a>

    @endif

    <a href="{{ route('support.attachment.download', $attachment) }}"
       class="mt-2 block rounded-xl border border-gray-200 dark:border-gray-600 p-3 text-sm break-all"
       rel="nofollow">

        <span class="flex items-center gap-2 font-semibold">
    <svg class="w-5 h-5 shrink-0"
         viewBox="0 0 24 24"
         fill="none"
         stroke="currentColor"
         stroke-width="1.7"
         aria-hidden="true">
        <path d="M21 11.5l-9 9a6 6 0 0 1-8.5-8.5l10-10a4 4 0 0 1 5.7 5.7l-10 10a2 2 0 0 1-2.8-2.8l9-9"/>
    </svg>
            {{ $attachment->original_name }}
        </span>

        <span class="block text-xs opacity-70 mt-1">
            {{ number_format($attachment->size / 1024, 0) }} KB
            &middot;
            {{ $fr ? 'Telecharger' : 'Download' }}
        </span>

    </a>
@endforeach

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

        <div class="p-3 sm:p-4 border-t border-gray-100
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
                              rows="2"
                              required
                              maxlength="5000"
                              class="w-full rounded-xl border
                                     border-gray-200
                                     dark:border-gray-600
                                     bg-white dark:bg-gray-900
                                     dark:text-white p-4
                                     outline-none
                                     focus:ring-2
                                     focus:ring-primary">{{ session('success') ? '' : old('message') }}</textarea>

                    <p class="text-xs text-gray-500 mt-2">

                        {{ $fr
                            ? 'Ne partagez pas de données confidentielles.'
                            : 'Do not share confidential data.' }}

                    </p>

                    <button type="submit"
                            aria-label="{{ $fr ? 'Envoyer' : 'Send' }}" class="mt-4 bg-primary hover:bg-secondary
                                   text-white font-bold
                                   px-6 py-3 rounded-xl">

                        ➤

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

            @if($conversation->canReceiveMessages())
    <form method="POST"
          enctype="multipart/form-data"
          action="{{ route('support.attachment.upload', $conversation->reference) }}"
          class="mt-4 flex flex-wrap items-center gap-3">

        @csrf

        <label class="flex-1 min-w-0 text-sm">
            <span class="block font-semibold mb-2">
                {{ $fr ? 'Joindre un fichier' : 'Attach a file' }}
            </span>

            <input type="file"
                   name="attachment"
                   accept=".jpg,.jpeg,.png,.webp,.pdf"
                   required
                   class="block w-full text-sm file:rounded-xl file:border-0 file:bg-primary/10 file:text-primary file:px-4 file:py-3">
        </label>

        <button type="submit"
                class="rounded-xl bg-primary text-white px-5 py-3 text-sm font-semibold">
            {{ $fr ? 'Envoyer le fichier' : 'Send file' }}
        </button>

        <p class="w-full text-xs text-gray-500">
            JPG, PNG, WEBP, PDF - 10 MB max.
        </p>

    </form>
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

<script>document.addEventListener("DOMContentLoaded", function(){const el=document.getElementById("gp-chat-history");if(el)el.scrollTop=el.scrollHeight;});</script>
<script>
(() => {
 const start = () => {
 const history = document.getElementById('gp-chat-history');
 if (!history || new URL(location.href).searchParams.has('page')) return;
 let busy = false;
 const timer = setInterval(async () => {
 if (busy || document.hidden || !history.isConnected) return;
 busy = true;
 try {
 const response = await fetch(location.href, {credentials:'same-origin', cache:'no-store', redirect:'manual'});
 if (response.type === 'opaqueredirect' || [401,403,419].includes(response.status)) { clearInterval(timer); return; }
 if (!response.ok) return;
 const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
 const next = doc.getElementById('gp-chat-history');
 if (!next || next.innerHTML === history.innerHTML) return;
 const bottom = history.scrollHeight - history.scrollTop - history.clientHeight < 80;
 const top = history.scrollTop;
 if (window.gpMergeChatMessages) window.gpMergeChatMessages(history, next);
 history.scrollTop = bottom ? history.scrollHeight : top;
 } catch (_) { /* retry on next interval */ } finally { busy = false; }
 }, 5000);
 window.addEventListener('pagehide', () => clearInterval(timer), {once:true});
 };
 if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
})();
</script>
<script>
(() => {
 const start = () => {
  const history = document.getElementById('gp-chat-history');
  const input = document.getElementById('message');
  const viewport = window.visualViewport;
  if (!history || !input || !viewport) return;
  const form = input.closest('form');
  if (!form) return;
  const mobile = matchMedia('(pointer: coarse)');
  let frame = 0;
  let wasOpen = false;
  const update = () => {
   cancelAnimationFrame(frame);
   frame = requestAnimationFrame(() => {
    const open = mobile.matches && document.activeElement === input && viewport.scale < 1.1 && window.innerHeight - viewport.height > 100;
    if (!open) {
     if (wasOpen) history.style.removeProperty('max-height');
     wasOpen = false;
     return;
    }
    const bottom = history.scrollHeight - history.scrollTop - history.clientHeight < 80;
    history.style.maxHeight = Math.max(96, Math.floor(viewport.height - form.getBoundingClientRect().height - 40)) + 'px';
    if (bottom) history.scrollTop = history.scrollHeight;
    const button = form.querySelector('button[type="submit"]');
    if (button && (!wasOpen || button.getBoundingClientRect().bottom > viewport.offsetTop + viewport.height)) {
     button.scrollIntoView({block:'nearest', inline:'nearest', behavior:'instant'});
    }
    wasOpen = true;
   });
  };
  viewport.addEventListener('resize', update);
  input.addEventListener('focus', update);
  input.addEventListener('blur', update);
  window.addEventListener('orientationchange', update);
 };
 if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true}); else start();
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
 const search = document.getElementById('gp-thread-search');
 search?.addEventListener('input', () => document.querySelectorAll('[data-gp-thread]').forEach(row => { row.style.display = row.textContent.toLowerCase().includes(search.value.toLowerCase()) ? '' : 'none'; }));
 const input = document.getElementById('message');
 input?.addEventListener('keydown', e => { if(e.key === 'Enter' && !e.shiftKey && !e.isComposing && input.value.trim()) { e.preventDefault(); input.form.requestSubmit(); } });
});
</script>

{{-- GESTPHAR_REST05_A --}}

<style>
.gp-messenger-shell {
    width: 100%;
    max-width: 100%;
    min-width: 0;
}
.gp-messenger-conversation {
    min-width: 0;
    min-height: 78dvh;
}
#gp-chat-history {
    min-height: 180px;
    height: 55dvh;
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
}
.gp-messenger-sidebar {
    min-width: 0;
    max-height: 85dvh;
    overflow-y: auto;
    scrollbar-width: thin;
}
[data-gp-thread] {
    min-height: 72px;
    transition: background-color .15s ease;
}
[data-gp-thread]:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}
.gp-messenger-conversation textarea {
    resize: vertical;
    min-height: 48px;
    max-height: 180px;
}
@media (max-width: 1023px) {
    .gp-messenger-sidebar {
        display: none;
    }
    .gp-messenger-conversation {
        min-height: 75dvh;
    }
    #gp-chat-history {
        height: 48dvh;
    }
}
@media (prefers-reduced-motion: reduce) {
    [data-gp-thread] {
        transition: none;
    }
}
</style>

<script src="{{ asset('js/gp-chat-history.js') }}" defer></script>

@endsection