<div wire:ignore data-gp-admin-history
    x-data="{ timer: null, busy: false, init() { this.timer = setInterval(() => this.refresh(), 15000); }, destroy() { clearInterval(this.timer); }, async refresh() { if (this.busy || document.hidden || !this.$el.isConnected) return; this.busy = true; try { const r = await fetch(this.$el.dataset.refreshUrl, {headers: {Accept: 'application/json'}, cache: 'no-store', redirect: 'error'}); if ([401,403,419].includes(r.status)) { clearInterval(this.timer); return; } if (!r.ok) return; const doc = new DOMParser().parseFromString(await r.text(), 'text/html'); const next = doc.querySelector('[data-gp-admin-history]'); if (!next || !this.$el.isConnected || next.innerHTML === this.$el.innerHTML) return; const near = this.$el.scrollHeight - this.$el.scrollTop - this.$el.clientHeight < 60; const pos = this.$el.scrollTop; this.$el.replaceChildren(...Array.from(next.childNodes)); this.$el.scrollTop = near ? this.$el.scrollHeight : pos; } catch (e) {} finally { this.busy = false; } } }"
    data-refresh-url="{{ route('gp.admin.chat.refresh', ['record' => $conversationId]) }}" class="space-y-3 overflow-y-auto p-3 w-full" style="width: 100%; min-width: 0; height: clamp(10rem, 44vh, 36rem); height: clamp(10rem, 44dvh, 36rem); max-height: 55dvh; overscroll-behavior: contain; min-height: 10rem; border: 1px solid #94a3b844; border-radius: 1rem" aria-label="{{ app()->getLocale() === 'en' ? 'Messages' : 'Messages' }}">
    @foreach ($messages as $message)
        <div class="flex {{ $message->sender_type === 'admin' ? 'justify-end' : 'justify-start' }}">
            <div class="rounded-xl px-4 py-2 {{ $message->sender_type === 'admin' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100' }}" style="max-width: min(92%, 60rem); min-width: 0; overflow-wrap: anywhere">
                <div class="text-xs opacity-80">{{ $message->sender_type === 'admin' ? 'Support GESTPHAR' : (app()->getLocale() === 'en' ? 'Customer' : 'Client') }}</div>
                <div class="whitespace-pre-wrap break-words">{{ $message->message }}</div>
                <div class="text-xs opacity-80">{{ $message->created_at?->format('d/m/Y H:i') }}</div>
            </div>
        </div>
    @endforeach
</div>
