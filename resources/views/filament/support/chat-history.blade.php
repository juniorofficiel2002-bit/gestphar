<div wire:ignore data-gp-admin-history
     data-gp-progressive-history
     data-history-url="{{ route('gp.admin.history', $conversationReference ?? \App\Models\SupportConversation::findOrFail($conversationId)->reference) }}"
     data-history-locale="{{ app()->getLocale() }}"
    x-data="{ timer: null, busy: false, init() { this.timer = setInterval(() => this.refresh(), 5000); }, destroy() { clearInterval(this.timer); }, async refresh() { if (this.busy || document.hidden || !this.$el.isConnected) return; this.busy = true; try { const r = await fetch(this.$el.dataset.refreshUrl, {headers: {Accept: 'text/html'}, cache: 'no-store', redirect: 'error'}); if ([401,403,419].includes(r.status)) { clearInterval(this.timer); return; } if (!r.ok) return; const doc = new DOMParser().parseFromString(await r.text(), 'text/html'); const next = doc.querySelector('[data-gp-admin-history]'); if (!next || !this.$el.isConnected || next.innerHTML === this.$el.innerHTML) return; const near = this.$el.scrollHeight - this.$el.scrollTop - this.$el.clientHeight < 60; const pos = this.$el.scrollTop; if (window.gpMergeChatMessages) window.gpMergeChatMessages(this.$el, next); this.$el.scrollTop = near ? this.$el.scrollHeight : pos; } catch (e) {} finally { this.busy = false; } } }"
    data-refresh-url="{{ route('gp.admin.chat.refresh', ['record' => $conversationId]) }}" class="space-y-3 overflow-y-auto p-3 w-full" style="width: 100%; min-width: 0; height: 62vh; height: 62dvh; max-height: 70dvh; overscroll-behavior: contain; min-height: 10rem; border: 1px solid #94a3b844; border-radius: 1rem" aria-label="{{ app()->getLocale() === 'en' ? 'Messages' : 'Messages' }}">
    @foreach ($messages as $message)
        <div data-gp-message-id="{{ $message->id }}" class="flex {{ $message->sender_type === 'admin' ? 'justify-end' : 'justify-start' }}">
            <div class="rounded-xl px-4 py-2 {{ $message->sender_type === 'admin' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100' }}" style="max-width: min(92%, 60rem); min-width: 0; overflow-wrap: anywhere">
                <div class="text-xs opacity-80">{{ $message->sender_type === 'admin' ? 'Support GESTPHAR' : ($message->sender?->name ?? (app()->getLocale() === 'en' ? 'Customer' : 'Client')) }}</div>
                <div class="whitespace-pre-wrap break-words">{{ $message->message }}</div>

@foreach($message->attachments as $attachment)

    @if(in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true))

        <a href="{{ route('gp.admin.attachment.download', $attachment) }}"
           class="block mt-3 overflow-hidden rounded-xl">

            <img
                src="{{ route('gp.admin.attachment.preview', $attachment) }}"
                alt="{{ $attachment->original_name }}"
                loading="lazy"
                decoding="async"
                width="320"
                height="240"
                class="block rounded-xl object-contain"
                style="width: 100%; max-width: 320px; max-height: 240px; aspect-ratio: 4 / 3;"
            >

        </a>

    @endif

    <a href="{{ route('gp.admin.attachment.download', $attachment) }}"
       class="block mt-2 rounded-lg border p-3 text-sm break-all"
       rel="nofollow">
        {{ $attachment->original_name }}
        <span class="block text-xs opacity-80">
            {{ number_format($attachment->size / 1024, 0) }} KB
        </span>
    </a>
@endforeach
                <div class="text-xs opacity-80">{{ $message->created_at?->format('d/m/Y H:i') }}</div>
            </div>
        </div>
    @endforeach
</div>

@if(isset($conversationReference) && ($conversationOpen ?? false))

    <div class="mt-4 rounded-xl border p-4"
         x-data="{ sending: false, feedback: '', failed: false }">

        <div class="text-sm font-semibold mb-3">
            {{ app()->getLocale() === 'en'
                ? 'Attach a file'
                : 'Joindre un fichier' }}
        </div>

        <div class="gp-chat-attachment-control">

    <button type="button"
            x-on:click="$refs.attachment.click()"
            x-bind:disabled="sending"
            aria-label="{{ app()->getLocale() === 'en' ? 'Attach a file' : 'Joindre un fichier' }}"
            class="gp-chat-paperclip">

        <svg width="24" height="24"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.8"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">

            <path d="M21 11.5l-9.2 9.2a6 6 0 0 1-8.5-8.5l10-10a4 4 0 0 1 5.7 5.7l-10 10a2 2 0 0 1-2.8-2.8l9.2-9.2"/>

        </svg>

    </button>

    <input type="file"
           x-ref="attachment"
           accept=".jpg,.jpeg,.png,.webp,.pdf"
           x-on:change="feedback = $refs.attachment.files[0]?.name || ''; failed = false"
           hidden>

</div>

        <button type="button"
                x-bind:disabled="sending"
                x-on:click="
                    if (sending || !$refs.attachment.files.length) return;
                    sending = true;
                    const data = new FormData();
                    data.append('attachment', $refs.attachment.files[0]);
                    fetch($el.dataset.uploadUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': $el.dataset.csrf,
                            'Accept': 'application/json'
                        },
                        body: data
                    }).then(async response => {
                        if (response.redirected) {
                            throw new Error($el.dataset.error);
                        }

                        const result = await response.json();

                        if (!response.ok || result.success !== true) {
                            throw new Error(result.message || $el.dataset.error);
                        }

                        $refs.attachment.value = '';
                        feedback = result.message;
                        failed = false;

                    }).catch(error => {
                        feedback = error.message || $el.dataset.error;
                        failed = true;
                    }).finally(() => {
                        sending = false;
                    });
                "
                data-upload-url="{{ route('gp.admin.attachment.upload', $conversationReference) }}"
                data-csrf="{{ csrf_token() }}"
                data-error="{{ app()->getLocale() === 'en' ? 'Unable to send the file.' : 'Impossible de transmettre le fichier.' }}"
                class="mt-3 rounded-lg bg-primary-600 text-white px-4 py-2 text-sm font-semibold">

            {{ app()->getLocale() === 'en'
                ? 'Send file'
                : 'Envoyer le fichier' }}

        </button>

        <p class="mt-2 text-xs opacity-70">
            JPG, PNG, WEBP, PDF - 10 MB max.
        </p>

        <p x-show="feedback"
           x-text="feedback"
           role="status"
           aria-live="polite"
           x-bind:class="failed ? 'text-danger-600' : 'text-success-600'"
           class="mt-3 text-sm font-medium">
        </p>

    </div>

@endif


<script src="{{ asset('js/gp-chat-history.js') }}" defer></script>

<style>
    .gp-chat-attachment-control {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .gp-chat-paperclip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #475569;
        cursor: pointer;
    }

    .dark .gp-chat-paperclip {
        background: #374151;
        color: #e2e8f0;
    }

    .gp-chat-paperclip:hover {
        color: #059669;
    }

    .gp-chat-paperclip:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    [data-gp-admin-history] img {
        max-width: 100%;
        height: auto;
    }

    [data-gp-admin-history] [data-gp-message-id] {
        min-width: 0;
        overflow-wrap: anywhere;
    }
</style>