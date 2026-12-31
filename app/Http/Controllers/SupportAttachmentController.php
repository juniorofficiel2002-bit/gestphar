<?php

namespace App\Http\Controllers;

use App\Models\SupportAttachment;
use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupportAttachmentController extends Controller
{
    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    private function authorizeConversation(
        SupportConversation $conversation,
        bool $admin
    ): User {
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
        } else {
            abort_unless(
                (int) $conversation->user_id === (int) $user->id,
                404
            );
        }

        return $user;
    }

    public function uploadClient(Request $request, string $reference)
    {
        return $this->upload($request, $reference, false);
    }

    public function uploadAdmin(Request $request, string $reference)
    {
        return $this->upload($request, $reference, true);
    }

    private function upload(
        Request $request,
        string $reference,
        bool $admin
    ) {
        $conversation = SupportConversation::query()
            ->where('reference', $reference)
            ->firstOrFail();

        if (!$admin) {
            $client = auth('web')->user();
            abort_unless($client instanceof User, 403);
            abort_unless((int) $conversation->user_id === (int) $client->id, 404);

            $canonical = SupportConversation::query()
                ->where('user_id', $client->id)
                ->where('subject', 'GESTPHAR')
                ->where('category', 'general')
                ->whereNull('order_id')
                ->orderBy('id')
                ->first();

            $conversation = $canonical ?? SupportConversation::query()
                ->where('user_id', $client->id)
                ->orderBy('id')
                ->firstOrFail();
        }

        $user = $this->authorizeConversation(
            $conversation,
            $admin
        );

        abort_unless($conversation->canReceiveMessages(), 409);

        $request->validate([
            'attachment' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
            ],
        ]);

        $file = $request->file('attachment');

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];

        $mime = $file->getMimeType();

        abort_unless(isset($extensions[$mime]), 422);

        $name = (string) Str::uuid()
            . '.' . $extensions[$mime];

        $directory = 'support-attachments/'
            . $conversation->id;

        $originalName = basename(
            str_replace('\\', '/', $file->getClientOriginalName())
        );

        $originalName = preg_replace(
            '/[\x00-\x1F\x7F]/u',
            '',
            $originalName
        );

        $originalName = Str::limit(
            $originalName ?: $name,
            200,
            ''
        );

        try {
            $path = Storage::disk('r2')->putFileAs(
                $directory,
                $file,
                $name,
                ['visibility' => 'private']
            );

            if (!$path) {
                throw new \RuntimeException('Attachment storage failed');
            }

            DB::transaction(function () use (
                $conversation,
                $user,
                $admin,
                $file,
                $mime,
                $path,
                $originalName
            ) {
                $locked = SupportConversation::query()
                    ->whereKey($conversation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->authorizeConversation($locked, $admin);

                if (!$locked->canReceiveMessages()) {
                    throw ValidationException::withMessages([
                        'attachment' => $this->tr(
                            'Cette conversation est fermee.',
                            'This conversation is closed.'
                        ),
                    ]);
                }

                $message = $locked->messages()->create([
                    'sender_id' => $user->id,
                    'sender_type' => $admin ? 'admin' : 'client',
                    'message' => '[Attachment] ' . $originalName,
                ]);

                $message->attachments()->create([
                    'path' => $path,
                    'original_name' => $originalName,
                    'mime_type' => $mime,
                    'size' => $file->getSize(),
                ]);

                $locked->last_message_at = now();
                $locked->saveOrFail();
            });

        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            $error = $this->tr(
                'Impossible de transmettre le fichier.',
                'Unable to send the attachment.'
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $error,
                ], 503);
            }

            return back()->withErrors([
                'attachment' => $error,
            ]);
        }

        try {
            if (!$admin) {
                foreach (
                    User::query()
                        ->where('is_admin', true)
                        ->cursor() as $recipient
                ) {
                    \Filament\Notifications\Notification::make()
                        ->title('Nouvelle piece jointe')
                        ->body('Un client a transmis un fichier.')
                        ->actions([
                            \Filament\Actions\Action::make('open')
                                ->label('Ouvrir la conversation')
                                ->url(route(
    'filament.admin.resources.support-conversations.conversation',
    ['record' => $conversation->id]
)),
                        ])
                        ->sendToDatabase($recipient);
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        // GESTPHAR_REST05_E

        $success = $this->tr(
            'Fichier envoye.',
            'Attachment sent.'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $success,
            ], 201);
        }

        return back()->with('success', $success);
    }

    // GESTPHAR_REST05_F1

    public function previewClient(SupportAttachment $attachment)
    {
        return $this->preview($attachment, false);
    }

    public function previewAdmin(SupportAttachment $attachment)
    {
        return $this->preview($attachment, true);
    }

    private function preview(
        SupportAttachment $attachment,
        bool $admin
    ) {
        $attachment->loadMissing('message.conversation');

        $conversation = $attachment->message?->conversation;

        abort_unless(
            $conversation instanceof SupportConversation,
            404
        );

        $this->authorizeConversation($conversation, $admin);

        $allowed = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        abort_unless(
            in_array($attachment->mime_type, $allowed, true),
            404
        );

        $prefix = 'support-attachments/'
            . $conversation->id . '/';

        abort_unless(
            str_starts_with($attachment->path, $prefix),
            404
        );

        $filename = substr(
            $attachment->path,
            strlen($prefix)
        );

        abort_unless(
            preg_match(
                '/^[a-f0-9-]{36}\.(jpg|png|webp)$/D',
                $filename
            ) === 1,
            404
        );

        $disk = Storage::disk('r2');

        abort_unless($disk->exists($attachment->path), 404);

        abort_unless(
            $disk->size($attachment->path) <= 10485760,
            404
        );

        return $disk->response(
            $attachment->path,
            'image.' . pathinfo($filename, PATHINFO_EXTENSION),
            [
                'Content-Type' => $attachment->mime_type,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Cross-Origin-Resource-Policy' => 'same-origin',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ],
            'inline'
        );
    }

    public function downloadClient(SupportAttachment $attachment)
    {
        return $this->download($attachment, false);
    }

    public function downloadAdmin(SupportAttachment $attachment)
    {
        return $this->download($attachment, true);
    }

    private function download(
        SupportAttachment $attachment,
        bool $admin
    ) {
        $attachment->loadMissing('message.conversation');

        $conversation = $attachment->message?->conversation;

        abort_unless($conversation instanceof SupportConversation, 404);

        $this->authorizeConversation($conversation, $admin);

        abort_unless(
            str_starts_with(
                $attachment->path,
                'support-attachments/' . $conversation->id . '/'
            ),
            404
        );

        abort_unless(
            Storage::disk('r2')->exists($attachment->path),
            404
        );

        $extension = match ($attachment->mime_type) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            default => 'bin',
        };

        return Storage::disk('r2')->download(
            $attachment->path,
            'GESTPHAR-' . $attachment->id . '.' . $extension,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
