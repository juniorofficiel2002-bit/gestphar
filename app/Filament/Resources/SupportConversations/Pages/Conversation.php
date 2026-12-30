<?php

namespace App\Filament\Resources\SupportConversations\Pages;

use App\Filament\Resources\SupportConversations\SupportConversationResource;
use App\Models\SupportConversation;
use Filament\Resources\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Conversation extends Page
{
    protected static string $resource =
        SupportConversationResource::class;

    protected string $view =
        'filament.support.conversation';

    // GESTPHAR_REST05_G

    #[\Livewire\Attributes\Locked]
    public int $conversationId;

    public string $reply = '';

    public function mount(int $record): void
    {
        $this->ensureAdministrator();

        $this->conversationId = $record;

        SupportConversation::query()
            ->findOrFail($record);
    }

    private function ensureAdministrator(): void
    {
        $adminId = auth('admin')->id();

        abort_unless(
            $adminId
            && \App\Models\User::query()
                ->whereKey($adminId)
                ->where('is_admin', true)
                ->exists()
            && SupportConversationResource::canViewAny(),
            403
        );
    }

    private function authorizedConversation(): SupportConversation
    {
        $this->ensureAdministrator();

        return SupportConversation::query()
            ->with('user')
            ->findOrFail($this->conversationId);
    }

    public function getTitle(): string
    {
        return app()->getLocale() === 'en'
            ? 'Messaging'
            : 'Messagerie';
    }

    protected function getViewData(): array
    {
        $conversation = $this->authorizedConversation();

        $messages = $conversation->messages()
            ->with(['sender', 'attachments'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->reverse();

        $conversation->unreadForAdmin()
            ->whereIn('id', $messages->pluck('id'))
            ->update(['read_at' => now()]);

        return [
            'conversation' => $conversation,
            'messages' => $messages,
            'threads' => SupportConversation::query()
                ->with(['user', 'latestMessage'])
                ->withCount('unreadForAdmin')
                ->orderByDesc('last_message_at')
                ->limit(100)
                ->get(),
        ];
    }

    public function sendReply(): void
    {
        $conversation = $this->authorizedConversation();

        $this->validate([
            'reply' => ['required', 'string', 'max:5000'],
        ]);

        $message = trim($this->reply);

        if ($message === '') {
            throw ValidationException::withMessages([
                'reply' => app()->getLocale() === 'en'
                    ? 'Please enter a message.'
                    : 'Veuillez saisir un message.',
            ]);
        }

        $rateKey = 'gp-admin-chat-reply:' . auth('admin')->id();

        if (
            \Illuminate\Support\Facades\RateLimiter::tooManyAttempts(
                $rateKey,
                30
            )
        ) {
            throw ValidationException::withMessages([
                'reply' => app()->getLocale() === 'en'
                    ? 'Please wait before sending another message.'
                    : 'Veuillez patienter avant un nouvel envoi.',
            ]);
        }

        \Illuminate\Support\Facades\RateLimiter::hit(
            $rateKey,
            60
        );

        DB::transaction(function () use ($conversation, $message) {

            $this->ensureAdministrator();

            $locked = SupportConversation::query()
                ->whereKey($conversation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$locked->canReceiveMessages()) {
                throw ValidationException::withMessages([
                    'reply' => app()->getLocale() === 'en'
                        ? 'This conversation is closed.'
                        : 'Cette conversation est fermee.',
                ]);
            }

            $locked->messages()->create([
                'sender_id' => auth('admin')->id(),
                'sender_type' => 'admin',
                'message' => $message,
            ]);

            $locked->assigned_to = auth('admin')->id();
            $locked->last_message_at = now();
            $locked->saveOrFail();
        }, 3);

        $this->reset('reply');

        Notification::make()
            ->title(
                app()->getLocale() === 'en'
                    ? 'Message sent'
                    : 'Message envoye'
            )
            ->success()
            ->send();
    }
}