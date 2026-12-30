<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Models\SupportConversation;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use Throwable;

class SupportController extends Controller
{
    // ============================================
    // CONFIGURATION
    // ============================================

    private const MESSAGE_MAX_LENGTH = 5000;

    private const SUBJECT_MAX_LENGTH = 255;

    private const CONVERSATIONS_PER_PAGE = 15;

    private const MESSAGES_PER_PAGE = 30;

    private const CATEGORIES = [
        'general',
        'payment',
        'license',
        'installation',
        'download',
        'technical',
    ];

    // ============================================
    // TRADUCTION
    // ============================================

    private function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // LISTE DES CONVERSATIONS
    // ============================================

    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user, 403);

        $conversations = SupportConversation::query()

            ->where('user_id', $user->id)

            ->with('latestMessage')->withCount('unreadForClient')

            ->orderByDesc('last_message_at')

            ->orderByDesc('id')

            ->paginate(
                self::CONVERSATIONS_PER_PAGE
            );

        $orders = Order::query()

            ->where('user_id', $user->id)

            ->latest()

            ->get([
                'id',
                'reference',
                'status',
            ]);

        return response()

            ->view('support.index', [

                'conversations' => $conversations,

                'orders' => $orders,

            ])

            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            )

            ->header(
                'Referrer-Policy',
                'no-referrer'
            )

            ->header(
                'X-Robots-Tag',
                'noindex, nofollow'
            );
    }

    // ============================================
    // CREATION D'UNE CONVERSATION
    // ============================================

    public function store(Request $request)
    {
        $user = $request->user();

        abort_unless($user, 403);

        $validated = $request->validate([

            'subject' => [

                'required',

                'string',

                'max:' . self::SUBJECT_MAX_LENGTH,

            ],

            'category' => [

                'required',

                'in:' . implode(
                    ',',
                    self::CATEGORIES
                ),

            ],

            'order_id' => [

                'nullable',

                'integer',

                'min:1',

            ],

            'message' => [

                'required',

                'string',


                'max:' . self::MESSAGE_MAX_LENGTH,

            ],

        ]);

        $subject = trim(
            $validated['subject']
        );

        $message = trim(
            $validated['message']
        );

        if ($subject === '') {

            throw ValidationException::withMessages([

                'subject' => $this->tr(

                    'Veuillez saisir un sujet.',

                    'Please enter a subject.'

                ),

            ]);
        }

        if ($message === '') {

            throw ValidationException::withMessages([

                'message' => $this->tr(

                    'Veuillez saisir un message.',

                    'Please enter a message.'

                ),

            ]);
        }

        // ========================================
        // VERIFICATION DE LA COMMANDE
        // ========================================

        $orderId = $validated['order_id'] ?? null;

        if ($orderId !== null) {

            $ownsOrder = Order::query()

                ->whereKey($orderId)

                ->where('user_id', $user->id)

                ->exists();

            abort_unless(
                $ownsOrder,
                403
            );
        }

        // ========================================
        // ENREGISTREMENT TRANSACTIONNEL
        // ========================================

        try {

            $conversation = DB::transaction(

                function () use (
                    $user,
                    $validated,
                    $subject,
                    $message,
                    $orderId
                ): SupportConversation {

                    if ($orderId !== null) {

                        $order = Order::query()

                            ->whereKey($orderId)

                            ->where(
                                'user_id',
                                $user->id
                            )

                            ->lockForUpdate()

                            ->first();

                        abort_unless(
                            $order,
                            403
                        );
                    }

                    $conversation =
                        SupportConversation::create([

                            'reference' =>
                                'SUP-' .
                                strtoupper(
                                    Str::random(16)
                                ),

                            'user_id' =>
                                $user->id,

                            'order_id' =>
                                $orderId,

                            'subject' =>
                                $subject,

                            'category' =>
                                $validated['category'],

                            'priority' =>
                                'normal',

                            'status' =>
                                'open',

                            'last_message_at' =>
                                now(),

                        ]);

                    $conversation->messages()
                        ->create([

                            'sender_id' =>
                                $user->id,

                            'sender_type' =>
                                'client',

                            'message' =>
                                $message,

                        ]);

                    return $conversation;

                },

                3
            );

        } catch (
            \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
            $exception
        ) {

            throw $exception;

        } catch (Throwable $exception) {

            Log::error(

                'GESTPHAR: support conversation creation failed.',

                [

                    'user_id' => $user->id,

                    'exception' =>
                        get_class($exception),

                ]
            );

            return back()

                ->withInput()

                ->withErrors([

                    'message' => $this->tr(

                        'Impossible d’envoyer votre demande. Veuillez réessayer.',

                        'Unable to send your request. Please try again.'

                    ),

                ]);
        }

        $this->notifySupport(
            $conversation
        );

        return redirect()

            ->route(

                'support.show',

                $conversation->reference

            )

            ->with(

                'success',

                $this->tr(

                    'Votre demande a été envoyée au support.',

                    'Your request has been sent to support.'

                )
            );
    }

    // ============================================
    // CONSULTATION D'UNE CONVERSATION
    // ============================================

    public function show(
        Request $request,
        string $reference
    ) {

        $conversation =
            $this->findOwnedConversation(

                $request,

                $reference

            );

        $messages = $conversation->messages()

            ->with(['sender:id,name', 'attachments'])

            ->orderByDesc('id')

            ->paginate(
                self::MESSAGES_PER_PAGE
            );

        // Marquer uniquement les messages affiches.

        $conversation->unreadForClient()

            ->whereIn(

                'id',

                $messages->pluck('id')

            )

            ->update([

                'read_at' => now(),

            ]);

        return response()

            ->view('support.show', [

                'conversation' => $conversation,

                'messages' => $messages,
                'threads' => SupportConversation::query()->where('user_id', $request->user()->id)->with('latestMessage')->withCount('unreadForClient')->orderByDesc('last_message_at')->limit(50)->get(),

            ])

            ->header(

                'Cache-Control',

                'private, no-store, max-age=0'

            )

            ->header(

                'Referrer-Policy',

                'no-referrer'

            )

            ->header(

                'X-Robots-Tag',

                'noindex, nofollow'

            );
    }

    // ============================================
    // REPONSE DU CLIENT
    // ============================================

    public function reply(
        Request $request,
        string $reference
    ) {

        $user = $request->user();

        abort_unless(
            $user,
            403
        );

        $validated = $request->validate([

            'message' => [

                'required',

                'string',


                'max:' . self::MESSAGE_MAX_LENGTH,

            ],

        ]);

        $message = trim(
            $validated['message']
        );

        if ($message === '') {

            throw ValidationException::withMessages([

                'message' => $this->tr(

                    'Veuillez saisir un message valide.',

                    'Please enter a valid message.'

                ),

            ]);
        }

        try {

            $conversation = DB::transaction(

                function () use (
                    $reference,
                    $user,
                    $message
                ): SupportConversation {

                    $conversation =
                        SupportConversation::query()

                            ->where(
                                'reference',
                                $reference
                            )

                            ->where(
                                'user_id',
                                $user->id
                            )

                            ->lockForUpdate()

                            ->firstOrFail();

                    if (
                        !$conversation->canReceiveMessages()
                    ) {

                        throw ValidationException::withMessages([

                            'message' => $this->tr(

                                'Cette conversation est terminée. Veuillez la rouvrir avant de répondre.',

                                'This conversation has ended. Please reopen it before replying.'

                            ),

                        ]);
                    }

                    $conversation->messages()
                        ->create([

                            'sender_id' =>
                                $user->id,

                            'sender_type' =>
                                'client',

                            'message' =>
                                $message,

                        ]);

                    $conversation->last_message_at =
                        now();

                    $conversation->saveOrFail();

                    return $conversation;

                },

                3
            );

        } catch (ValidationException $exception) {

            throw $exception;

        } catch (
            \Illuminate\Database\Eloquent\ModelNotFoundException
            $exception
        ) {

            throw $exception;

        } catch (Throwable $exception) {

            Log::error(

                'GESTPHAR: support reply failed.',

                [

                    'user_id' =>
                        $user->id,

                    'exception' =>
                        get_class($exception),

                ]
            );

            return back()

                ->withInput()

                ->withErrors([

                    'message' => $this->tr(

                        'Impossible d’envoyer le message. Veuillez réessayer.',

                        'Unable to send the message. Please try again.'

                    ),

                ]);
        }

        $this->notifySupport(
            $conversation
        );

        return redirect()

            ->route(
                'support.show',
                $reference
            )

            ->with(

                'success',

                $this->tr(

                    'Message envoyé.',

                    'Message sent.'

                )
            );
    }

    // ============================================
    // FERMETURE D'UNE CONVERSATION
    // ============================================

    public function close(
        Request $request,
        string $reference
    ) {

        $conversation =
            $this->findOwnedConversation(

                $request,

                $reference

            );

        SupportConversation::query()

            ->whereKey(
                $conversation->id
            )

            ->where(
                'user_id',
                $request->user()->id
            )

            ->whereIn('status', [

                'open',

                'in_progress',

                'resolved',

            ])

            ->update([

                'status' => 'closed',

                'closed_at' => now(),

            ]);

        return redirect()

            ->route(

                'support.show',

                $reference

            )

            ->with(

                'success',

                $this->tr(

                    'Conversation fermée.',

                    'Conversation closed.'

                )
            );
    }

    // ============================================
    // REOUVERTURE D'UNE CONVERSATION
    // ============================================

    public function reopen(
        Request $request,
        string $reference
    ) {

        $conversation =
            $this->findOwnedConversation(

                $request,

                $reference

            );

        SupportConversation::query()

            ->whereKey(
                $conversation->id
            )

            ->where(
                'user_id',
                $request->user()->id
            )

            ->whereIn('status', [

                'closed',

                'resolved',

            ])

            ->update([

                'status' => 'open',

                'closed_at' => null,

            ]);

        return redirect()

            ->route(

                'support.show',

                $reference

            )

            ->with(

                'success',

                $this->tr(

                    'Conversation réouverte.',

                    'Conversation reopened.'

                )
            );
    }

    // ============================================
    // VERIFICATION DE LA PROPRIETE
    // ============================================

    private function findOwnedConversation(
        Request $request,
        string $reference
    ): SupportConversation {

        abort_unless(
            $request->user(),
            403
        );

        return SupportConversation::query()

            ->where(
                'reference',
                $reference
            )

            ->where(
                'user_id',
                $request->user()->id
            )

            ->firstOrFail();
    }

    // ============================================
    // NOTIFICATION DU SUPPORT
    // ============================================

    private function notifySupport(
        SupportConversation $conversation
    ): void {
        if (config('gestphar-mail.enabled', false) !== true) return;


        try {

            // Aucun envoi reel en local ou testing.

            if (
                !app()->environment('production')
            ) {

                return;
            }

            $email = trim(

                (string) Setting::get(

                    'support_email',

                    ''

                )
            );

            if (!filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )) {

                return;
            }

            // Limiter les notifications successives
            // pour une meme conversation.

            $allowed = cache()->add(

                'support-notification:'
                    . $conversation->id,

                true,

                now()->addMinutes(5)

            );

            if (!$allowed) {

                return;
            }

            $url = route(

                'filament.admin.resources.support-conversations.index'

            );

            $message =
                "Une demande d'assistance GESTPHAR "
                . "nécessite votre attention.\n\n"
                . "Référence : "
                . $conversation->reference
                . "\n\n"
                . "Administration :\n"
                . $url;

            Mail::mailer('smtp')->raw(

                $message,

                function ($mail) use ($email) {

                    $mail->to($email)

                        ->subject(

                            'Assistance client - GESTPHAR'

                        );
                }
            );

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR: support notification failed.',

                [

                    'conversation_id' =>
                        $conversation->id,

                    'exception' =>
                        get_class($exception),

                ]
            );
        }
    }
}