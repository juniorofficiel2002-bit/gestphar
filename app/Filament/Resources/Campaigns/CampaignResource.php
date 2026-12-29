<?php

namespace App\Filament\Resources\Campaigns;

use App\Filament\Resources\Campaigns\Pages\ManageCampaigns;
use App\Filament\Support\AdminNavigation;
use App\Models\Campaign;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-megaphone';


    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 20;

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::COMMUNICATION
        );
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Campagnes',
            'Campaigns'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr('Campagne', 'Campaign');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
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
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny()
            && $record->status === 'draft';
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    private static function audiences(): array
    {
        return [
            'all' => self::tr(
                'Tous les clients consentants',
                'All consenting customers'
            ),

            'buyers' => self::tr(
                'Clients ayant effectué un achat',
                'Customers with purchases'
            ),

            'non_buyers' => self::tr(
                'Clients sans achat',
                'Customers without purchases'
            ),
        ];
    }

    private static function statuses(): array
    {
        return [
            'draft' => self::tr('Brouillon', 'Draft'),
            'scheduled' => self::tr('Programmée', 'Scheduled'),
            'sending' => self::tr('En cours', 'Sending'),
            'completed' => self::tr('Terminée', 'Completed'),
            'cancelled' => self::tr('Annulée', 'Cancelled'),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make(
                self::tr(
                    'Informations générales',
                    'General information'
                )
            )
                ->schema([

                    TextInput::make('name')
                        ->label(self::tr('Nom', 'Name'))
                        ->required()
                        ->maxLength(150),

                    Select::make('audience')
                        ->label(self::tr(
                            'Destinataires',
                            'Recipients'
                        ))
                        ->options(self::audiences())
                        ->default('all')
                        ->required(),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make('Version française')
                ->schema([

                    TextInput::make('subject_fr')
                        ->label('Objet du message')
                        ->required()
                        ->maxLength(200),

                    Textarea::make('message_fr')
                        ->label('Message')
                        ->required()
                        ->rows(10)
                        ->maxLength(20000),

                ])
                ->columnSpanFull(),

            Section::make('English version')
                ->schema([

                    TextInput::make('subject_en')
                        ->label('Email subject')
                        ->required()
                        ->maxLength(200),

                    Textarea::make('message_en')
                        ->label('Message')
                        ->required()
                        ->rows(10)
                        ->maxLength(20000),

                ])
                ->columnSpanFull(),

            Section::make(
                self::tr(
                    'Programmation',
                    'Scheduling'
                )
            )
                ->schema([

                    DateTimePicker::make('scheduled_at')
                        ->label(self::tr(
                            'Date prévue',
                            'Scheduled date'
                        ))
                        ->seconds(false)
                        ->nullable(),

                ])
                ->columnSpanFull(),

        ]);
    }

    public static function validateCampaign(array $data): array
    {
        abort_unless(static::canViewAny(), 403);

        $validated = Validator::make($data, [
            'name' => 'required|string|max:150',
            'subject_fr' => 'required|string|max:200',
            'subject_en' => 'required|string|max:200',
            'message_fr' => 'required|string|max:20000',
            'message_en' => 'required|string|max:20000',
            'audience' => 'required|in:all,buyers,non_buyers',
            'scheduled_at' => 'nullable|date',
        ])->validate();

        foreach (['subject_fr', 'subject_en'] as $field) {
            if (preg_match('/[\r\n]/', $validated[$field])) {
                throw ValidationException::withMessages([
                    $field => self::tr(
                        'Objet du message invalide.',
                        'Invalid email subject.'
                    ),
                ]);
            }
        }

        return $validated;
    }

    public static function table(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(
                fn ($query) => $query->withCount([
                    'recipients',
                    'sentRecipients',
                    'failedRecipients',
                    'pendingRecipients',
                ])
            )

            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('name')
                    ->label(self::tr('Campagne', 'Campaign'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('audience')
                    ->label(self::tr('Audience', 'Audience'))
                    ->formatStateUsing(
                        fn ($state) =>
                            self::audiences()[$state] ?? $state
                    )
                    ->wrap(),

                TextColumn::make('status')
                    ->label(self::tr('Statut', 'Status'))
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::statuses()[$state] ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'draft' => 'gray',
                        'scheduled' => 'info',
                        'sending' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('recipients_count')
                    ->label(self::tr('Destinataires', 'Recipients'))
                    ->sortable(),

                TextColumn::make('sent_recipients_count')
                    ->label(self::tr('Envoyés', 'Sent'))
                    ->badge()
                    ->color('success'),

                TextColumn::make('failed_recipients_count')
                    ->label(self::tr('Échecs', 'Failed'))
                    ->badge()
                    ->color('danger'),

                TextColumn::make('pending_recipients_count')
                    ->label(self::tr('En attente', 'Pending'))
                    ->badge()
                    ->color('warning'),

                TextColumn::make('scheduled_at')
                    ->label(self::tr('Programmation', 'Scheduled'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('completed_at')
                    ->label(self::tr('Terminée le', 'Completed at'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->options(self::statuses()),

                SelectFilter::make('audience')
                    ->options(self::audiences()),

            ])

            ->recordActions([

                EditAction::make()
                    ->visible(
                        fn (Campaign $record) =>
                            static::canEdit($record)
                    )
                    ->using(function (
                        Campaign $record,
                        array $data
                    ): Campaign {

                        abort_unless(
                            static::canViewAny(),
                            403
                        );

                        $validated =
                            static::validateCampaign($data);

                        $updated = Campaign::whereKey($record->id)
                            ->where('status', 'draft')
                            ->update($validated);

                        abort_unless($updated === 1, 409);

                        return $record->fresh();
                    }),

                Action::make('schedule')
                    ->label(self::tr(
                        'Programmer',
                        'Schedule'
                    ))
                    ->icon('heroicon-o-calendar-days')
                    ->color('info')
                    ->visible(
                        fn (Campaign $record) =>
                            $record->status === 'draft'
                    )
                    ->requiresConfirmation()
                    ->action(function (Campaign $record) {

                        abort_unless(
                            static::canViewAny(),
                            403
                        );

                        if (
                            Setting::get(
                                'marketing_enabled',
                                'false'
                            ) !== 'true'
                            || !Route::has('marketing.unsubscribe')
                        ) {
                            Notification::make()
                                ->title(self::tr(
                                    'Les campagnes ne sont pas encore activées.',
                                    'Campaigns are not enabled yet.'
                                ))
                                ->warning()
                                ->send();

                            return;
                        }

                        $date = $record->scheduled_at ?? now();

                        if ($date->lt(now())) {
                            $date = now();
                        }

                        $updated = Campaign::whereKey($record->id)
                            ->where('status', 'draft')
                            ->update([
                                'status' => 'scheduled',
                                'scheduled_at' => $date,
                            ]);

                        abort_unless($updated === 1, 409);

                        Notification::make()
                            ->title(self::tr(
                                'Campagne programmée',
                                'Campaign scheduled'
                            ))
                            ->success()
                            ->send();
                    }),

                Action::make('cancel')
                    ->label(self::tr(
                        'Annuler',
                        'Cancel'
                    ))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(
                        fn (Campaign $record) =>
                            in_array(
                                $record->status,
                                ['draft', 'scheduled'],
                                true
                            )
                    )
                    ->action(function (Campaign $record) {

                        abort_unless(
                            static::canViewAny(),
                            403
                        );

                        $updated = Campaign::whereKey($record->id)
                            ->whereIn('status', [
                                'draft',
                                'scheduled',
                            ])
                            ->update([
                                'status' => 'cancelled',
                            ]);

                        abort_unless($updated === 1, 409);

                        Notification::make()
                            ->title(self::tr(
                                'Campagne annulée',
                                'Campaign cancelled'
                            ))
                            ->success()
                            ->send();
                    }),

            ])

            ->toolbarActions([])

            ->paginated([10, 25, 50]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCampaigns::route('/'),
        ];
    }
}