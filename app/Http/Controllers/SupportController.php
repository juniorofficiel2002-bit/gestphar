<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SupportController extends Controller
{
    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user, 403);

        $conversations = SupportConversation::where(
            'user_id',
            $user->id
        )
            ->withCount('unreadForClient')
            ->orderByDesc('last_message_at')
            ->paginate(15);

        $orders = Order::where(
            'user_id',
            $user->id
        )
            ->latest()
            ->get(['id', 'reference', 'status']);

        return response()
            ->view('support.index', [
                'conversations' => $conversations,
                'orders' => $orders,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $user = $request->user();

        abort_unless($user, 403);

        $validated = $request->validate([

            'subject' => 'required|string|max:255',

            'category' => [
                'required',
                'in:general,payment,license,installation,download,technical',
            ],

            'order_id' => 'nullable|integer',

            'message' => 'required|string|min:10|max:5000',

        ]);

        if (!empty($validated['order_id'])) {

            $ownsOrder = Order::whereKey(
                $validated['order_id']
            )
                ->where('user_id', $user->id)
                ->exists();

            abort_unless($ownsOrder, 403);
        }

        $conversation = DB::transaction(function () use (
            $user,
            $validated
        ) {

            $conversation = SupportConversation::create([

                'reference' => 'SUP-' .
                    strtoupper(Str::random(16)),

                'user_id' => $user->id,

                'order_id' => $validated['order_id'] ?? null,

                'subject' => $validated['subject'],

                'category' => $validated['category'],

                'priority' => 'normal',

                'status' => 'open',

                'last_message_at' => now(),

            ]);

            $conversation->messages()->create([

                'sender_id' => $user->id,

                'sender_type' => 'client',

                'message' => $validated['message'],

            ]);

            return $conversation;

        }, 3);

        $this->notifySupport($conversation);

        return redirect()
            ->route('support.show', $conversation->reference)
            ->with('success', $this->tr(
                'Votre demande a été envoyée au support.',
                'Your request has been sent to support.'
            ));
    }

    public function show(
        Request $request,
        string $reference
    ) {
        $conversation = $this->findOwnedConversation(
            $request,
            $reference
        );

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->orderByDesc('id')
            ->paginate(30);

        $conversation->unreadForClient()
            ->whereIn('id', $messages->pluck('id'))
            ->update([
                'read_at' => now(),
            ]);

        return response()
            ->view('support.show', [
                'conversation' => $conversation,
                'messages' => $messages,
            ])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function reply(
        Request $request,
        string $reference
    ) {
        $user = $request->user();

        abort_unless($user, 403);

        $validated = $request->validate([
            'message' => 'required|string|min:2|max:5000',
        ]);

        $conversation = DB::transaction(function () use (
            $request,
            $reference,
            $user,
            $validated
        ) {

            $conversation = SupportConversation::where(
                'reference',
                $reference
            )
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $conversation->canReceiveMessages(),
                403
            );

            $conversation->messages()->create([

                'sender_id' => $user->id,

                'sender_type' => 'client',

                'message' => $validated['message'],

            ]);

            $conversation->update([
                'last_message_at' => now(),
            ]);

            return $conversation;

        }, 3);

        $this->notifySupport($conversation);

        return redirect()
            ->route('support.show', $reference)
            ->with('success', $this->tr(
                'Message envoyé.',
                'Message sent.'
            ));
    }

    public function close(
        Request $request,
        string $reference
    ) {
        $conversation = $this->findOwnedConversation(
            $request,
            $reference
        );

        SupportConversation::whereKey($conversation->id)
            ->whereIn('status', ['open', 'in_progress', 'resolved'])
            ->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

        return back()->with('success', $this->tr(
            'Conversation fermée.',
            'Conversation closed.'
        ));
    }

    public function reopen(
        Request $request,
        string $reference
    ) {
        $conversation = $this->findOwnedConversation(
            $request,
            $reference
        );

        SupportConversation::whereKey($conversation->id)
            ->whereIn('status', ['closed', 'resolved'])
            ->update([
                'status' => 'open',
                'closed_at' => null,
            ]);

        return back()->with('success', $this->tr(
            'Conversation réouverte.',
            'Conversation reopened.'
        ));
    }

    private function findOwnedConversation(
        Request $request,
        string $reference
    ): SupportConversation {

        abort_unless($request->user(), 403);

        return SupportConversation::where(
            'reference',
            $reference
        )
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function notifySupport(
        SupportConversation $conversation
    ): void {

        try {

            $email = Setting::get('support_email');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            $allowed = cache()->add(
                'support-notification:' . $conversation->id,
                true,
                now()->addMinutes(5)
            );

            if (!$allowed) {
                return;
            }

            Mail::raw(
                "Une demande d'assistance GESTPHAR "
                . "nécessite votre attention.\n\n"
                . "Référence : {$conversation->reference}\n\n"
                . "Connectez-vous à votre administration "
                . "pour consulter la conversation.",
                function ($mail) use ($email) {

                    $mail->to($email)
                        ->subject('Assistance client - GESTPHAR');

                }
            );

        } catch (\Throwable $e) {

            Log::warning('GESTPHAR support notification failed', [
                'conversation_id' => $conversation->id,
                'exception' => get_class($e),
            ]);
        }
    }
}