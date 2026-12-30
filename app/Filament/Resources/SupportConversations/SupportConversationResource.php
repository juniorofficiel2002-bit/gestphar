<?php

namespace App\Filament\Resources\SupportConversations;

use App\Filament\Resources\SupportConversations\Pages\ManageSupportConversations;
use App\Filament\Support\AdminNavigation;
use App\Models\SupportConversation;
use App\Models\User;

use BackedEnum;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

use Throwable;

class SupportConversationResource extends Resource
{
    protected static ?string $model =
        SupportConversation::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-chat-bubble-left-right';


    protected static ?string $recordTitleAttribute =
        'reference';

    protected static ?int $navigationSort = 10;

    // ============================================
    // TRADUCTION
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Messagerie',
            'Messaging'
        );
    }

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::COMMUNICATION
        );
    }

    public static function getModelLabel(): string
    {
        return 'Conversation';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Conversations';
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && User::query()
                ->whereKey($user->getKey())
                ->where('is_admin', true)
                ->exists();
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    // ============================================
    // MESSAGES NON LUS
    // ============================================

    public static function getNavigationBadge(): ?string
    {
        if (!static::canViewAny()) {
            return null;
        }

        $count = SupportConversation::query()
            ->whereHas('unreadForAdmin')
            ->count();

        return $count > 0
            ? (string) $count
            : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    // ============================================
    // STATUTS
    // ============================================

    private static function statuses(): array
    {
        return [
            'open' => self::tr(
                'Ouverte',
                'Open'
            ),

            'in_progress' => self::tr(
                'En cours',
                'In progress'
            ),

            'resolved' => self::tr(
                'Résolue',
                'Resolved'
            ),

            'closed' => self::tr(
                'Fermée',
                'Closed'
            ),
        ];
    }

    // ============================================
    // PRIORITES
    // ============================================

    private static function priorities(): array
    {
        return [
            'low' => self::tr(
                'Faible',
                'Low'
            ),

            'normal' => 'Normal',

            'high' => self::tr(
                'Élevée',
                'High'
            ),

            'urgent' => 'Urgent',
        ];
    }

    // ============================================
    // CATEGORIES
    // ============================================

    private static function categories(): array
    {
        return [
            'general' => self::tr(
                'Général',
                'General'
            ),

            'payment' => self::tr(
                'Paiement',
                'Payment'
            ),

            'license' => self::tr(
                'Licence',
                'License'
            ),

            'installation' => 'Installation',

            'download' => self::tr(
                'Téléchargement',
                'Download'
            ),

            'technical' => self::tr(
                'Technique',
                'Technical'
            ),
        ];
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(
                fn ($query) => $query
                    ->with([
                        'user',
                        'order',
                        'latestMessage',
                    ])
                    ->withCount('unreadForAdmin')
            )

            ->defaultSort(
                'last_message_at',
                'desc'
            )

            ->columns([

                TextColumn::make('reference')
                    ->label(
                        self::tr(
                            'Référence',
                            'Reference'
                        )
                    )
                    ->searchable()
                    ->copyable(),

                \Filament\Tables\Columns\ImageColumn::make('user.profile_photo_path')->getStateUsing(fn (SupportConversation $record) => $record->user?->getFilamentAvatarUrl())->defaultImageUrl(asset('images/gp-person.svg'))->circular(),
                TextColumn::make('user.name')
                    ->label(
                        self::tr(
                            'Client',
                            'Customer'
                        )
                    )
                    ->searchable(),

                TextColumn::make('latestMessage.message')->label(self::tr('Dernier message', 'Last message'))->limit(70),
                TextColumn::make('subject')
                    ->label(
                        self::tr(
                            'Sujet',
                            'Subject'
                        )
                    )
                    ->searchable()
                    ->wrap(),

                TextColumn::make('category')
                    ->label(
                        self::tr(
                            'Catégorie',
                            'Category'
                        )
                    )
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::categories()[$state]
                            ?? $state
                    ),

                TextColumn::make('priority')
                    ->label(
                        self::tr(
                            'Priorité',
                            'Priority'
                        )
                    )
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::priorities()[$state]
                            ?? $state
                    )
                    ->color(
                        fn ($state) => match ($state) {
                            'urgent' => 'danger',
                            'high' => 'warning',
                            'normal' => 'info',
                            default => 'gray',
                        }
                    ),

                TextColumn::make('status')
                    ->label(
                        self::tr(
                            'Statut',
                            'Status'
                        )
                    )
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::statuses()[$state]
                            ?? $state
                    )
                    ->color(
                        fn ($state) => match ($state) {
                            'open' => 'info',
                            'in_progress' => 'warning',
                            'resolved' => 'success',
                            default => 'gray',
                        }
                    ),

                TextColumn::make(
                    'unread_for_admin_count'
                )
                    ->label(
                        self::tr(
                            'Non lus',
                            'Unread'
                        )
                    )
                    ->badge()
                    ->color(
                        fn ($state) =>
                            $state > 0
                                ? 'warning'
                                : 'gray'
                    ),

                TextColumn::make('order.reference')
                    ->label(
                        self::tr(
                            'Commande',
                            'Order'
                        )
                    )
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('last_message_at')
                    ->label(
                        self::tr(
                            'Dernier message',
                            'Last message'
                        )
                    )
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->label(
                        self::tr(
                            'Statut',
                            'Status'
                        )
                    )
                    ->options(self::statuses()),

                SelectFilter::make('priority')
                    ->label(
                        self::tr(
                            'Priorité',
                            'Priority'
                        )
                    )
                    ->options(self::priorities()),

            ])

            ->recordActions([

                Action::make('openConversation')
                    ->label(self::tr('Messagerie', 'Messaging'))
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->url(fn (SupportConversation $record) =>
                        static::getUrl('conversation', [
                            'record' => $record->getKey(),
                        ])
                    ),

                static::conversationAction(),

            ])

            ->toolbarActions([])

            ->paginated([
                10,
                25,
                50,
            ]);
    }

    // ============================================
    // ACTION CONVERSATION
    // ============================================

    private static function conversationAction(): Action
    {
        return Action::make('conversation')

            ->label(
                self::tr(
                    'Ouvrir',
                    'Open'
                )
            )

            ->icon(
                'heroicon-o-chat-bubble-left-right'
            )

            ->color('primary')

            ->modalHeading(
                fn (SupportConversation $record) =>
                    ($record->user?->name ?? 'Client') . ' - ' . $record->subject
            )

            ->modalWidth('screen')->slideOver(false)

            ->fillForm(
                function (
                    SupportConversation $record
                ): array {

                    abort_unless(
                        static::canViewAny(),
                        403
                    );

                    $record->refresh();

                    $messages = $record->messages()
                        ->latest('id')
                        ->limit(100)
                        ->get();

                    $record->unreadForAdmin()
                        ->whereIn(
                            'id',
                            $messages->pluck('id')
                        )
                        ->update([
                            'read_at' => now(),
                        ]);

                    $history = $messages

                        ->reverse()

                        ->map(function ($message) {

                            $sender =
                                $message->sender_type === 'admin'

                                ? 'Support GESTPHAR'

                                : self::tr(
                                    'Client',
                                    'Customer'
                                );

                            return $sender
                                . ' — '
                                . $message->created_at
                                    ?->format('d/m/Y H:i')
                                . "\n"
                                . $message->message;
                        })

                        ->implode("\n\n──────────────\n\n");

                    return [
                        'history' => $history,
                        'reply' => null,
                        'status' => $record->status,
                        'priority' => $record->priority,
                    ];
                }
            )

            ->schema([

                \Filament\Schemas\Components\View::make('filament.support.chat-history')
                    ->viewData(fn (SupportConversation $record): array => [
                        'messages' => $record->messages()->with(['sender', 'attachments'])->latest('id')->limit(100)->get()->reverse(),
                        'conversationId' => $record->getKey(),
'conversationReference' => $record->reference,
'conversationOpen' => $record->canReceiveMessages(),
                    ])
                    ->columnSpanFull(),

                Textarea::make('reply')

                    ->label(
                        self::tr(
                            'Réponse',
                            'Reply'
                        )
                    )

                    ->placeholder(
                        self::tr(
                            'Écrire un message...',
                            'Write a message...'
                        )
                    )

                    ->rows(3)

                    ->nullable()

                    ->maxLength(5000)

                    ->columnSpanFull(),

                Select::make('status')

                    ->label(
                        self::tr(
                            'Statut',
                            'Status'
                        )
                    )

                    ->options(
                        self::statuses()
                    )

                    ->required(),

                Select::make('priority')

                    ->label(
                        self::tr(
                            'Priorité',
                            'Priority'
                        )
                    )

                    ->options(
                        self::priorities()
                    )

                    ->required(),

            ])

            ->modalSubmitActionLabel(
                self::tr(
                    'Enregistrer',
                    'Save'
                )
            )

            ->modalCancelActionLabel(
                self::tr(
                    'Annuler',
                    'Cancel'
                )
            )

            ->action(
                function (
                    SupportConversation $record,
                    array $data,
                    Action $action
                ): void {

                    static::saveConversation(
                        $record,
                        $data,
                        $action
                    );
                }
            );
    }

    // ============================================
    // ENREGISTREMENT
    // ============================================

    private static function saveConversation(
        SupportConversation $record,
        array $data,
        Action $action
    ): void {

        abort_unless(
            static::canViewAny(),
            403
        );

        $validated = Validator::make(
            $data,
            [
                'reply' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],

                'status' => [
                    'required',
                    'in:open,in_progress,resolved,closed',
                ],

                'priority' => [
                    'required',
                    'in:low,normal,high,urgent',
                ],
            ]
        )->validate();

        $reply = trim(
            $validated['reply'] ?? ''
        );

        if (
            filled($validated['reply'] ?? null)
            && $reply === ''
        ) {
            Notification::make()

                ->title(
                    self::tr(
                        'Réponse trop courte.',
                        'Reply is too short.'
                    )
                )

                ->warning()

                ->send();

            $action->halt();

            return;
        }

        $adminId = auth()->id();

        try {

            $conversation = DB::transaction(

                function () use (
                    $record,
                    $validated,
                    $reply,
                    $adminId
                ): SupportConversation {

                    $conversation =
                        SupportConversation::query()

                            ->whereKey(
                                $record->getKey()
                            )

                            ->lockForUpdate()

                            ->firstOrFail();

                    $conversation->status =
                        $validated['status'];

                    $conversation->priority =
                        $validated['priority'];

                    $conversation->assigned_to =
                        $adminId;

                    $conversation->closed_at =
                        in_array(
                            $validated['status'],
                            [
                                'resolved',
                                'closed',
                            ],
                            true
                        )

                        ? (
                            $conversation->closed_at
                            ?? now()
                        )

                        : null;

                    if ($reply !== '') {

                        $conversation->messages()
                            ->create([
                                'sender_id' =>
                                    $adminId,

                                'sender_type' =>
                                    'admin',

                                'message' =>
                                    $reply,
                            ]);

                        $conversation->last_message_at =
                            now();
                    }

                    $conversation->saveOrFail();

                    return $conversation->load(
                        'user'
                    );

                },

                3
            );

        } catch (ValidationException $exception) {

            throw $exception;

        } catch (Throwable $exception) {

            Log::error(
                'GESTPHAR: support save failed.',
                [
                    'conversation_id' =>
                        $record->getKey(),

                    'exception' =>
                        get_class($exception),
                ]
            );

            Notification::make()

                ->title(
                    self::tr(
                        'Échec de l’enregistrement.',
                        'Unable to save.'
                    )
                )

                ->danger()

                ->send();

            $action->halt();

            return;
        }

        if ($reply !== '') {

            static::notifyCustomer(
                $conversation
            );
        }

        Notification::make()

            ->title(
                self::tr(
                    'Enregistré',
                    'Saved'
                )
            )

            ->success()

            ->send();
    }

    // ============================================
    // NOTIFICATION CLIENT
    // ============================================

    private static function notifyCustomer(
        SupportConversation $conversation
    ): void {
        if (config('gestphar-mail.enabled', false) !== true) return;


        try {

            if (!app()->environment('production')) {
                return;
            }

            $user = $conversation->user;

            if (!$user instanceof User) {
                return;
            }

            if ($user->email_verified_at === null) {
                return;
            }

            $email = trim(
                (string) $user->email
            );

            if (!filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )) {
                return;
            }

            $fr = $user->locale !== 'en';

            $url = route(
                'support.show',
                $conversation->reference
            );

            $subject = $fr

                ? 'Nouvelle réponse du support GESTPHAR'

                : 'New reply from GESTPHAR support';

            $message = $fr

                ? "Bonjour,\n\n"
                    . "Notre équipe a répondu à votre demande.\n\n"
                    . "Référence : {$conversation->reference}\n\n"
                    . "Consultez votre espace personnel :\n"
                    . "{$url}\n\n"
                    . "L'équipe GESTPHAR"

                : "Hello,\n\n"
                    . "Our team has replied to your request.\n\n"
                    . "Reference: {$conversation->reference}\n\n"
                    . "Open your personal account:\n"
                    . "{$url}\n\n"
                    . "The GESTPHAR team";

            Mail::mailer('smtp')->raw(

                $message,

                function ($mail) use (
                    $email,
                    $subject
                ) {

                    $mail->to($email)
                        ->subject($subject);
                }
            );

        } catch (Throwable $exception) {

            Log::warning(
                'GESTPHAR: support notification failed.',
                [
                    'conversation_id' =>
                        $conversation->getKey(),

                    'exception' =>
                        get_class($exception),
                ]
            );
        }
    }

    // ============================================
    // PAGES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' =>
                ManageSupportConversations::route('/'),

            'conversation' =>
                \App\Filament\Resources\SupportConversations\Pages\Conversation::route('/{record}/conversation'),

        ];
    }
}