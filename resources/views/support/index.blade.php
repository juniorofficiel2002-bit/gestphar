@extends('layouts.app')

@section('title', app()->getLocale() === 'en' ? 'Messages' : 'Messagerie')

@section('content')
@php($fr = app()->getLocale() !== 'en')

<div class="gp-client-messenger-start w-full max-w-4xl mx-auto px-2 sm:px-4 py-4">
    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm">
        <header class="flex items-center gap-3 px-4 py-4 text-white" style="background:#075e54">
            <img src="{{ \App\Models\Setting::portalImage('site_logo_url') }}" alt="" class="h-11 w-11 rounded-full bg-white object-contain p-1 shrink-0">
            <div class="min-w-0">
                <h1 class="font-bold text-base">GESTPHAR</h1>
                <p class="text-xs text-white/80">{{ $fr ? 'Assistance client' : 'Customer support' }}</p>
            </div>
        </header>

        <div class="px-4 py-5 sm:px-6">
            <p class="text-sm text-slate-600 dark:text-slate-300 mb-4">
                {{ $fr ? 'Envoyez votre premier message. Tous vos échanges avec notre équipe seront ensuite conservés dans une conversation unique.' : 'Send your first message. All future exchanges with our team will be kept in one conversation.' }}
            </p>

            @if($errors->any())
                <div role="alert" class="mb-4 rounded-xl bg-red-50 dark:bg-red-950/30 p-3 text-sm text-red-700 dark:text-red-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('support.store') }}" class="flex items-end gap-2">
                @csrf
                <label class="sr-only" for="gp-first-support-message">{{ $fr ? 'Votre message' : 'Your message' }}</label>
                <textarea id="gp-first-support-message" name="message" rows="2" maxlength="5000" required class="min-w-0 flex-1 resize-y rounded-2xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 py-3 text-base text-slate-900 dark:text-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20" placeholder="{{ $fr ? 'Écrire un message...' : 'Write a message...' }}">{{ old('message') }}</textarea>
                <button type="submit" aria-label="{{ $fr ? 'Envoyer' : 'Send' }}" title="{{ $fr ? 'Envoyer' : 'Send' }}" class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/></svg>
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
