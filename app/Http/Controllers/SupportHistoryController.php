<?php

namespace App\Http\Controllers;

use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Http\Request;

class SupportHistoryController extends Controller
{
    public function client(Request $request, string $reference)
    {
        return $this->history($request, $reference, false);
    }

    public function admin(Request $request, string $reference)
    {
        return $this->history($request, $reference, true);
    }

    private function history(
        Request $request,
        string $reference,
        bool $admin
    ) {
        $user = auth($admin ? 'admin' : 'web')->user();

        abort_unless($user instanceof User, 403);

        if ($admin) {
            abort_unless(
                User::query()
                    ->whereKey($user->id)
                    ->where('is_admin', true)
                    ->exists(),
                403
            );
        }

        $conversation = SupportConversation::query()
            ->where('reference', $reference)
            ->when(
                !$admin,
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->firstOrFail();

        $validated = $request->validate([
            'before' => ['required', 'integer', 'min:1'],
        ]);

        $messages = $conversation->messages()
            ->with(['sender', 'attachments'])
            ->where('id', '<', $validated['before'])
            ->orderByDesc('id')
            ->limit(31)
            ->get();

        $hasMore = $messages->count() > 30;

        $messages = $messages
            ->take(30)
            ->reverse()
            ->values();

        return response()->json([
            'has_more' => $hasMore,
            'messages' => $messages->map(
                function ($message) use ($admin) {
                    return [
                        'id' => (string) $message->id,

                        'mine' => $admin
                            ? $message->sender_type === 'admin'
                            : $message->sender_type === 'client',

                        'sender' => $message->sender_type === 'admin'
                            ? 'Support GESTPHAR'
                            : ($message->sender?->name ?? 'Client'),

                        'message' => $message->message,

                        'time' => $message->created_at
                            ?->format('d/m/Y H:i'),

                        'attachments' => $message->attachments
                            ->map(function ($attachment) use ($admin) {
                                $prefix = $admin
                                    ? 'gp.admin.attachment.'
                                    : 'support.attachment.';

                                $image = in_array(
                                    $attachment->mime_type,
                                    [
                                        'image/jpeg',
                                        'image/png',
                                        'image/webp',
                                    ],
                                    true
                                );

                                return [
                                    'name' => $attachment->original_name,

                                    'download' => route(
                                        $prefix . 'download',
                                        $attachment
                                    ),

                                    'preview' => $image
                                        ? route(
                                            $prefix . 'preview',
                                            $attachment
                                        )
                                        : null,
                                ];
                            })->values(),
                    ];
                }
            )->values(),
        ])->header('Cache-Control', 'private, no-store');
    }
}