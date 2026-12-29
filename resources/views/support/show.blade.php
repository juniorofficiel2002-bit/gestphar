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

<div class="w-full min-w-0 px-2 sm:px-4 py-3">

    

    <section class="bg-white dark:bg-gray-800 rounded-3xl
                    border border-gray-100 dark:border-gray-700
                    overflow-hidden shadow-sm flex flex-col gp-flex-safe" style="min-height: 65vh; min-height: 65dvh">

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

        <div id="gp-chat-history" style="height: 48vh; height: 48dvh; overscroll-behavior: contain; overflow-wrap: anywhere" class="p-6 bg-slate-50 dark:bg-gray-900/50
                    space-y-3 flex-1 min-h-[180px] overflow-y-auto gp-flex-safe">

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
 history.replaceChildren(...Array.from(next.childNodes).map(node => document.importNode(node,true)));
 history.scrollTop = bottom ? history.scrollHeight : top;
 } catch (_) { /* retry on next interval */ } finally { busy = false; }
 }, 15000);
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
@endsection