@extends('layouts.app')

@section('title', app()->getLocale() === 'en' ? 'Messages' : 'Messagerie')

@section('content')

@php
    $fr = app()->getLocale() !== 'en';


@endphp

<style>
    /* GB10_UI_04_B_CLIENT */

    .gp-direct-messenger {
        width: 100%;
        max-width: 860px;
        margin: 12px auto;
        min-width: 0;
        border-radius: 18px;
        overflow: hidden;
        border: 1px solid #94a3b844;
        background: #fff;
    }

    .gp-direct-header {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #075e54;
        color: white;
        padding: 16px;
    }

    .gp-direct-header img {
        width: 44px;
        height: 44px;
        object-fit: contain;
        border-radius: 50%;
        background: white;
        flex-shrink: 0;
    }

    .gp-direct-body {
        min-height: 230px;
        padding: 20px;
        background: #efeae2;
    }

    .gp-direct-composer {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px;
    }

    .gp-direct-input {
        flex: 1;
        width: 100%;
        min-width: 0;
        min-height: 48px;
        padding: 12px 16px;
        border: 1px solid #cbd5e1;
        border-radius: 24px;
        resize: vertical;
        font-size: 16px;
        background: white;
        color: #1f2937;
    }

    .gp-direct-send {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #008069;
        color: white;
        flex-shrink: 0;
    }

    .gp-direct-thread {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px;
        border-bottom: 1px solid #94a3b833;
        min-width: 0;
    }

    .gp-direct-thread:hover {
        background: #10b98110;
    }

    .gp-direct-thread-text {
        flex: 1;
        min-width: 0;
    }

    .gp-direct-preview {
        display: block;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        font-size: 12px;
        opacity: .75;
    }

    .dark .gp-direct-messenger {
        background: #1f2937;
        color: #e2e8f0;
    }

    .dark .gp-direct-body {
        background: #111b21;
    }

    .dark .gp-direct-input {
        background: #263238;
        border-color: #475569;
        color: white;
    }

    @media(max-width: 767px) {
        .gp-direct-messenger {
            margin: 4px auto;
            border-radius: 12px;
        }

        .gp-direct-header {
            padding: 12px;
        }

        .gp-direct-composer {
            padding: 8px;
        }
    }
</style>

<div class="gp-direct-messenger">

    <header class="gp-direct-header">

        <img src="{{ \App\Models\Setting::portalImage('site_logo_url') }}"
             alt="">

        <strong>GESTPHAR</strong>

    </header>

    @if($errors->any())

        <div role="alert" class="p-3 text-sm text-red-600">
            {{ $errors->first() }}
        </div>

    @endif

    @if($permanent)

        <a href="{{ route('support.show', $permanent->reference) }}"
           class="gp-direct-thread">

            <div class="gp-direct-thread-text">

                <strong>GESTPHAR</strong>

                <span class="gp-direct-preview">
                    {{ $permanent->latestMessage?->message }}
                </span>

            </div>

            @if($permanent->unread_for_client_count)
                <span class="rounded-full bg-primary text-white px-2 py-1 text-xs">
                    {{ $permanent->unread_for_client_count }}
                </span>
            @endif

            <span aria-hidden="true">&#8250;</span>

        </a>

    @else

        <div class="gp-direct-body"></div>

        <form method="POST"
              action="{{ route('support.store') }}"
              class="gp-direct-composer">

            @csrf

            <textarea name="message"
                      rows="1"
                      maxlength="5000"
                      required
                      class="gp-direct-input"
                      aria-label="{{ $fr ? 'Votre message' : 'Your message' }}"
                      placeholder="{{ $fr ? 'Ecrire un message...' : 'Write a message...' }}">{{ old('message') }}</textarea>

            <button type="submit"
                    class="gp-direct-send"
                    aria-label="{{ $fr ? 'Envoyer' : 'Send' }}">

                <svg width="23"
                     height="23"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     aria-hidden="true">

                    <path d="M22 2L9 15M22 2l-7 20-6-7-7-6z"/>

                </svg>

            </button>

        </form>

    @endif

    @foreach($conversations as $thread)

        @continue($permanent && $thread->id === $permanent->id)

        <a href="{{ route('support.show', $thread->reference) }}"
           class="gp-direct-thread">

            <div class="gp-direct-thread-text">

                <strong>GESTPHAR</strong>

                <span class="gp-direct-preview">
                    {{ $thread->latestMessage?->message }}
                </span>

                <small class="opacity-60">
                    {{ $thread->last_message_at?->format('d/m/Y H:i') }}
                </small>

            </div>

            @if($thread->unread_for_client_count)

                <span class="rounded-full bg-primary text-white px-2 py-1 text-xs">
                    {{ $thread->unread_for_client_count }}
                </span>

            @endif

            <span aria-hidden="true">&#8250;</span>

        </a>

    @endforeach

    <div class="p-3">
        {{ $conversations->links() }}
    </div>

</div>

@endsection