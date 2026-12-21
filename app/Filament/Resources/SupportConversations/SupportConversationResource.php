<?php

namespace App\Filament\Resources\SupportConversations;

use App\Filament\Resources\SupportConversations\Pages\ManageSupportConversations;
use App\Models\SupportConversation;
use BackedEnum;
use UnitEnum;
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

class SupportConversationResource extends Resource
{
    protected static ?string $model = SupportConversation::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup =
        'Relation client';

    protected static ?string $recordTitleAttribute = 'reference';

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    public static function getNavigationLabel(): string
    {
        return self::tr('Messagerie', 'Messaging');
    }

    public static function getNavigationGroup(): ?string
    {
        return self::tr('Relation client', 'Customer relations');
    }

    public static function getModelLabel(): string
    {
        return 'Conversation';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Conversations';
    }

    public static function canViewAny(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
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

    public static function getNavigationBadge(): ?string
    {
        if (!static::canViewAny()) {
            return null;
        }

        $count = SupportConversation::whereHas(
            'unreadForAdmin'
        )->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    private static function statuses(): array
    {
        return [
            'open' => self::tr('Ouverte', 'Open'),
            'in_progress' => self::tr('En cours', 'In progress'),
            'resolved' => self::tr('Résolue', 'Resolved'),
            'closed' => self::tr('Fermée', 'Closed'),
        ];
    }

    private static function priorities(): array
    {
        return [
            'low' => self::tr('Faible', 'Low'),
            'normal' => 'Normal',
            'high' => self::tr('Élevée', 'High'),
            'urgent' => 'Urgent',
        ];
    }

    public static function table(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(
                fn ($query) => $query
                    ->with(['user', 'order'])
                    ->withCount('unreadForAdmin')
            )

            ->defaultSort('last_message_at', 'desc')

            ->columns([

                TextColumn::make('reference')
                    ->label(self::tr('Référence', 'Reference'))
                    ->searchable()
                    ->copyable(),

                TextColumn::make('user.name')
                    ->label(self::tr('Client', 'Customer'))
                    ->searchable(),

                TextColumn::make('subject')
                    ->label(self::tr('Sujet', 'Subject'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('category')
                    ->label(self::tr('Catégorie', 'Category'))
                    ->badge(),

                TextColumn::make('priority')
                    ->label(self::tr('Priorité', 'Priority'))
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) => self::priorities()[$state] ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'urgent' => 'danger',
                        'high' => 'warning',
                        'normal' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->label(self::tr('Statut', 'Status'))
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) => self::statuses()[$state] ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'open' => 'info',
                        'in_progress' => 'warning',
                        'resolved' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('unread_for_admin_count')
                    ->label(self::tr('Non lus', 'Unread'))
                    ->badge()
                    ->color(fn ($state) =>
                        $state > 0 ? 'warning' : 'gray'
                    ),

                TextColumn::make('order.reference')
                    ->label(self::tr('Commande', 'Order'))
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('last_message_at')
                    ->label(self::tr('Dernier message', 'Last message'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->options(self::statuses()),

                SelectFilter::make('priority')
                    ->options(self::priorities()),

            ])

            ->recordActions([

                Action::make('conversation')

                    ->label(self::tr('Conversation', 'Conversation'))
                    ->icon('heroicon-o-chat-bubble-left-right')

                    ->modalHeading(
                        fn (SupportConversation $record) =>
                            $record->subject
                    )

                    ->modalWidth('5xl')

                    ->fillForm(function (SupportConversation $record) {

                        abort_unless(static::canViewAny(), 403);

                        $messages = $record->messages()
                            ->latest('id')
                            ->limit(100)
                            ->get();

                        $record->unreadForAdmin()
                            ->whereIn('id', $messages->pluck('id'))
                            ->update([
                                'read_at' => now(),
                            ]);

                        $history = $messages
                            ->reverse()
                            ->map(function ($message) {

                                $sender = $message->sender_type === 'admin'
                                    ? 'Support GESTPHAR'
                                    : 'Client';

                                return '[' .
                                    $message->created_at->format('d/m/Y H:i')
                                    . '] ' . $sender . "\n"
                                    . $message->message;

                            })
                            ->implode("\n\n--------------------\n\n");

                        return [
                            'history' => $history,
                            'status' => $record->status,
                            'priority' => $record->priority,
                        ];
                    })

                    ->schema([

                        Textarea::make('history')
                            ->label(self::tr(
                                '100 derniers messages',
                                'Last 100 messages'
                            ))
                            ->rows(16)
                            ->disabled()
                            ->dehydrated(false),

                        Textarea::make('reply')
                            ->label(self::tr(
                                'Votre réponse',
                                'Your reply'
                            ))
                            ->rows(5)
                            ->maxLength(5000),

                        Select::make('status')
                            ->label(self::tr('Statut', 'Status'))
                            ->options(self::statuses())
                            ->required(),

                        Select::make('priority')
                            ->label(self::tr('Priorité', 'Priority'))
                            ->options(self::priorities())
                            ->required(),

                    ])

                    ->modalSubmitActionLabel(
                        self::tr('Enregistrer', 'Save')
                    )

                    ->action(function (
                        SupportConversation $record,
                        array $data
                    ) {

                        abort_unless(static::canViewAny(), 403);

                        $validated = Validator::make($data, [
                            'reply' => 'nullable|string|min:2|max:5000',
                            'status' => 'required|in:open,in_progress,resolved,closed',
                            'priority' => 'required|in:low,normal,high,urgent',
                        ])->validate();

                        $reply = trim($validated['reply'] ?? '');

                        $conversation = DB::transaction(
                            function () use ($record, $validated, $reply) {

                                $conversation = SupportConversation::whereKey(
                                    $record->id
                                )
                                    ->lockForUpdate()
                                    ->firstOrFail();

                                $conversation->status =
                                    $validated['status'];

                                $conversation->priority =
                                    $validated['priority'];

                                $conversation->assigned_to =
                                    auth()->id();

                                $conversation->closed_at =
                                    in_array(
                                        $validated['status'],
                                        ['resolved', 'closed'],
                                        true
                                    )
                                        ? ($conversation->closed_at ?? now())
                                        : null;

                                if ($reply !== '') {

                                    $conversation->messages()->create([
                                        'sender_id' => auth()->id(),
                                        'sender_type' => 'admin',
                                        'message' => $reply,
                                    ]);

                                    $conversation->last_message_at = now();
                                }

                                $conversation->save();

                                return $conversation->fresh('user');

                            }, 3
                        );

                        if ($reply !== '') {

                            static::notifyCustomer($conversation);

                        }

                        Notification::make()
                            ->title(self::tr(
                                'Conversation enregistrée',
                                'Conversation saved'
                            ))
                            ->success()
                            ->send();
                    }),

            ])

            ->toolbarActions([])

            ->paginated([10, 25, 50]);
    }

    private static function notifyCustomer(
        SupportConversation $conversation
    ): void {

        try {

            $user = $conversation->user;

            if (!$user) {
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
                    . "Consultez votre espace personnel :\n{$url}\n\n"
                    . "L'équipe GESTPHAR"
                : "Hello,\n\n"
                    . "Our team has replied to your request.\n\n"
                    . "Reference: {$conversation->reference}\n\n"
                    . "Open your personal account:\n{$url}\n\n"
                    . "The GESTPHAR team";

            Mail::raw(
                $message,
                function ($mail) use ($user, $subject) {

                    $mail->to($user->email)
                        ->subject($subject);

                }
            );

        } catch (\Throwable $e) {

            Log::warning(
                'GESTPHAR support reply notification failed',
                [
                    'conversation_id' => $conversation->id,
                    'exception' => get_class($e),
                ]
            );
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSupportConversations::route('/'),
        ];
    }
}