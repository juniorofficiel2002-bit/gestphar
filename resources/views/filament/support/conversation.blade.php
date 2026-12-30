<x-filament-panels::page>

    @php
        $fr = app()->getLocale() !== 'en';
    @endphp

    <div class="gp-admin-messenger">

        <aside class="gp-admin-threads"
               x-data="{ search: '' }">

            <a href="{{ \App\Filament\Resources\SupportConversations\SupportConversationResource::getUrl('index') }}"
               class="gp-chat-back">

                {{ $fr ? 'Toutes les conversations' : 'All conversations' }}

            </a>

            <input type="search"
                   x-model="search"
                   placeholder="{{ $fr ? 'Rechercher' : 'Search' }}"
                   aria-label="{{ $fr ? 'Rechercher' : 'Search' }}"
                   class="gp-chat-search">

            @foreach($threads as $thread)

                <a
                    wire:key="thread-{{ $thread->id }}"
                    aria-current="{{ $thread->id === $conversation->id ? 'page' : 'false' }}"
                    href="{{ \App\Filament\Resources\SupportConversations\SupportConversationResource::getUrl('conversation', ['record' => $thread->id]) }}"
                    x-show="search === '' || $el.textContent.toLowerCase().includes(search.toLowerCase())"
                    class="gp-chat-thread {{ $thread->id === $conversation->id ? 'gp-chat-active' : '' }}">

                    <img src="{{ $thread->user?->getFilamentAvatarUrl() ?: asset('images/gp-person.svg') }}"
                         width="44"
                         height="44"
                         alt=""
                         loading="lazy"
                         class="gp-chat-avatar">

                    <div class="gp-chat-thread-text">

                        <strong>
                            {{ $thread->user?->name ?? 'Client' }}
                        </strong>

                        <span>
                            {{ $thread->subject }}
                        </span>

                        <small>
                            {{ $thread->latestMessage?->message }}
                        </small>

                    </div>

                    @if($thread->unread_for_admin_count)
                        <span class="gp-chat-unread">
                            {{ $thread->unread_for_admin_count }}
                        </span>
                    @endif

                </a>

            @endforeach

        </aside>

        <section class="gp-admin-conversation">

            <header class="gp-chat-header">

                <img src="{{ $conversation->user?->getFilamentAvatarUrl() ?: asset('images/gp-person.svg') }}"
                     width="48"
                     height="48"
                     alt=""
                     class="gp-chat-avatar">

                <div>
                    <strong>
                        {{ $conversation->user?->name ?? 'Client' }}
                    </strong>

                    <p>{{ $conversation->subject }}</p>

                    <small>{{ $conversation->reference }}</small>
                </div>

            </header>

            <div class="gp-chat-content">

                @include('filament.support.chat-history', [
                    'messages' => $messages,
                    'conversationId' => $conversation->id,
                    'conversationReference' => $conversation->reference,
                    'conversationOpen' => $conversation->canReceiveMessages(),
                ])

            </div>

            @if($conversation->canReceiveMessages())

                <form wire:submit="sendReply"
                      class="gp-chat-composer">

                    <textarea
                        wire:model="reply"
                        rows="2"
                        maxlength="5000"
                        required
                        aria-label="{{ $fr ? 'Votre message' : 'Your message' }}"
                        placeholder="{{ $fr ? 'Ecrire un message...' : 'Write a message...' }}"
                        class="gp-chat-input">
                    </textarea>

                    @error('reply')
                        <p class="text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror

                    <x-filament::button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="sendReply">

                        {{ $fr ? 'Envoyer' : 'Send' }}

                    </x-filament::button>

                </form>

            @else

                <div class="gp-chat-closed">
                    {{ $fr
                        ? 'Cette conversation est terminee.'
                        : 'This conversation has ended.' }}
                </div>

            @endif

        </section>

    </div>

    <style>
        .gp-admin-messenger {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr);
            gap: 16px;
            width: 100%;
            min-width: 0;
        }

        .gp-admin-threads,
        .gp-admin-conversation {
            border: 1px solid #94a3b844;
            border-radius: 16px;
            min-width: 0;
            overflow: hidden;
        }

        .gp-admin-threads {
            padding: 12px;
            max-height: 85dvh;
            overflow-y: auto;
        }

        .gp-chat-back {
            display: block;
            font-weight: 600;
            padding: 10px;
        }

        .gp-chat-search,
        .gp-chat-input {
            width: 100%;
            background: transparent;
            border: 1px solid #94a3b866;
            border-radius: 12px;
            padding: 12px;
            color: inherit;
        }

        .gp-chat-thread {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-top: 6px;
            border-radius: 12px;
            min-width: 0;
        }

        .gp-chat-thread:hover,
        .gp-chat-active {
            background: #10b98118;
        }

        .gp-chat-thread:focus-visible,
        .gp-chat-back:focus-visible,
        .gp-chat-search:focus-visible,
        .gp-chat-input:focus-visible {
            outline: 2px solid #059669;
            outline-offset: 2px;
        }

        .gp-chat-avatar {
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .gp-chat-thread-text {
            flex: 1;
            min-width: 0;
        }

        .gp-chat-thread-text strong,
        .gp-chat-thread-text span,
        .gp-chat-thread-text small {
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .gp-chat-thread-text span,
        .gp-chat-thread-text small {
            opacity: .75;
            font-size: 12px;
        }

        .gp-chat-unread {
            background: #047857;
            color: white;
            border-radius: 20px;
            padding: 4px 8px;
            font-size: 11px;
        }

        .gp-chat-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px;
            border-bottom: 1px solid #94a3b844;
            overflow-wrap: anywhere;
        }

        .gp-chat-header p,
        .gp-chat-header small {
            font-size: 12px;
            opacity: .75;
        }

        .gp-chat-content {
            padding: 12px;
            min-width: 0;
        }

        .gp-chat-composer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding: 16px;
            border-top: 1px solid #94a3b844;
        }

        .gp-chat-input {
            flex: 1 1 240px;
            resize: vertical;
        }

        .gp-chat-closed {
            padding: 16px;
            opacity: .75;
        }

        @media (max-width: 900px) {
            .gp-admin-messenger {
                grid-template-columns: minmax(0, 1fr);
            }

            .gp-admin-threads {
                max-height: 240px;
            }
        }
    </style>

</x-filament-panels::page>