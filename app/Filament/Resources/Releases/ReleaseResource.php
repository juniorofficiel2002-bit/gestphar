<?php

namespace App\Filament\Resources\Releases;

use App\Filament\Resources\Releases\Pages\CreateRelease;
use App\Filament\Resources\Releases\Pages\EditRelease;
use App\Filament\Resources\Releases\Pages\ListReleases;
use App\Filament\Resources\Releases\Pages\ViewRelease;
use App\Filament\Support\AdminNavigation;
use App\Models\Release;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReleaseResource extends Resource
{
    protected static ?string $model = Release::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 10;

    // ============================================
    // TRADUCTIONS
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

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::SOFTWARE
        );
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Versions',
            'Releases'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr(
            'Version',
            'Release'
        );
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    // ============================================
    // AUTORISATIONS ADMINISTRATIVES
    // ============================================

    private static function isAdmin(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin();
    }

    public static function canView(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isAdmin() && $record instanceof \App\Models\Release && !$record->is_published && !$record->trashed();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    // ============================================
    // FORMULAIRE ADMINISTRATIF
    // ============================================

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            // ====================================
            // NUMERO DE VERSION
            // ====================================

            TextInput::make('version')

                ->label('Version')

                ->required()

                ->maxLength(50)

                ->unique(ignoreRecord: true),

            // ====================================
            // TITRE
            // ====================================

            TextInput::make('title')

                ->label(self::tr(
                    'Titre',
                    'Title'
                ))

                ->required()

                ->maxLength(255),

            // ====================================
            // NOUVEAUTES
            // ====================================

            Textarea::make('changelog')

                ->label(self::tr(
                    'Nouveautés de la version',
                    'Release notes'
                ))

                ->rows(5)

                ->required()

                ->columnSpanFull(),

            // ====================================
            // INSTALLATEUR CLOUDFLARE R2
            // ====================================

            FileUpload::make('r2_file_path')

                ->label(self::tr(
                    'Installateur GESTPHAR (.exe)',
                    'GESTPHAR installer (.exe)'
                ))

                ->disk('r2')

                ->directory('releases')

                ->visibility('private')

                ->acceptedFileTypes([

                    'application/octet-stream',

                    'application/x-msdownload',

                    'application/vnd.microsoft.portable-executable',

                ])

                ->rules([
                    'extensions:exe',
                ])

                ->maxSize(102400)

                ->preventFilePathTampering()

                // GESTPHAR_RELEASE_INSTALLER_C06E

                ->saveUploadedFileUsing(
                    static function (
                        \Filament\Forms\Components\BaseFileUpload $component,
                        \Livewire\Features\SupportFileUploads\TemporaryUploadedFile $file
                    ): string {

                        $user = \Filament\Facades\Filament::auth()->user();

                        if (
                            !$user instanceof \App\Models\User
                            || !(bool) $user->is_admin
                        ) {
                            throw new \Illuminate\Auth\Access\AuthorizationException(
                                'GESTPHAR_INSTALLER_UPLOAD_ADMIN_REQUIRED'
                            );
                        }

                        $freshUser = \App\Models\User::query()
                            ->useWritePdo()
                            ->whereKey($user->getKey())
                            ->first();

                        if (
                            !$freshUser instanceof \App\Models\User
                            || !(bool) $freshUser->is_admin
                        ) {
                            throw new \Illuminate\Auth\Access\AuthorizationException(
                                'GESTPHAR_INSTALLER_UPLOAD_ADMIN_CHANGED'
                            );
                        }

                        if (
                            $component->getDiskName() !== 'r2'
                            || $component->getDirectory() !== 'releases'
                            || $component->getVisibility() !== 'private'
                        ) {
                            throw new \RuntimeException(
                                'GESTPHAR_INSTALLER_UPLOAD_CONFIGURATION_MISMATCH'
                            );
                        }

                        $record = $component->getRecord();

                        if ($record === null) {

                            if (!static::canCreate()) {
                                throw new \Illuminate\Auth\Access\AuthorizationException(
                                    'GESTPHAR_INSTALLER_CREATE_DENIED'
                                );
                            }

                        } elseif (
                            $record instanceof Release
                            && !$record->exists
                            && $record->getKey() === null
                        ) {

                            if (!static::canCreate()) {
                                throw new \Illuminate\Auth\Access\AuthorizationException(
                                    'GESTPHAR_INSTALLER_CREATE_DENIED'
                                );
                            }

                        } else {

                            if (
                                !$record instanceof Release
                                || !$record->exists
                                || $record->getKey() === null
                            ) {
                                throw new \Illuminate\Auth\Access\AuthorizationException(
                                    'GESTPHAR_INSTALLER_UPLOAD_RECORD_INVALID'
                                );
                            }

                            $freshRecord = Release::query()
                                ->useWritePdo()
                                ->whereKey($record->getKey())
                                ->first();

                            if (
                                !$freshRecord instanceof Release
                                || !static::canEdit($freshRecord)
                            ) {
                                throw new \Illuminate\Auth\Access\AuthorizationException(
                                    'GESTPHAR_INSTALLER_EDIT_DENIED'
                                );
                            }
                        }

                        $validator = \Illuminate\Support\Facades\Validator::make(
                            ['installer' => $file],
                            [
                                'installer' => [
                                    'required',
                                    'file',
                                    'extensions:exe',
                                    'mimetypes:application/octet-stream,application/x-msdownload,application/vnd.microsoft.portable-executable',
                                    'max:102400',
                                ],
                            ]
                        );

                        if ($validator->fails()) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                $component->getStatePath() =>
                                    $validator->errors()->first('installer'),
                            ]);
                        }

                        try {

                            $service = app(
                                \App\Services\TrashSafeUploadService::class
                            );

                            return $service->store(
                                $file,
                                'release_installer'
                            );

                        } catch (\RuntimeException $exception) {

                            throw \Illuminate\Validation\ValidationException::withMessages([
                                $component->getStatePath() => self::tr(
                                    'Impossible d’importer l’installateur sur Cloudflare R2.',
                                    'Unable to upload the installer to Cloudflare R2.'
                                ),
                            ]);
                        }
                    }
                )

                ->previewable(false)

                ->required()

                ->columnSpanFull(),

            // ====================================
            // TAILLE DU FICHIER
            // ====================================

            TextInput::make('file_size_mb')

                ->label(self::tr(
                    'Taille (Mo)',
                    'Size (MB)'
                ))

                ->numeric()

                ->minValue(0),

            // ====================================
            // DATE DE PUBLICATION
            // ====================================

            DateTimePicker::make('published_at')

                ->label(self::tr(
                    'Date de publication',
                    'Publication date'
                ))

                ->default(now())

                ->seconds(false),

            // ====================================
            // DISPONIBILITE
            // ====================================

            DateTimePicker::make('available_until')

                ->label(self::tr(
                    'Téléchargeable jusqu’au',
                    'Available until'
                ))

                ->after('published_at')

                ->nullable()

                ->seconds(false),

            // ====================================
            // PUBLICATION
            // ====================================

            Toggle::make('is_published')

                ->label(self::tr(
                    'Publié',
                    'Published'
                ))

                ->default(false),

        ]);
    }

    // ============================================
    // TABLEAU ADMINISTRATIF
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->columns([

                // =================================
                // VERSION
                // =================================

                TextColumn::make('version')

                    ->label('Version')

                    ->searchable()

                    ->badge(),

                // =================================
                // TITRE
                // =================================

                TextColumn::make('title')

                    ->label(self::tr(
                        'Titre',
                        'Title'
                    ))

                    ->searchable(),

                // =================================
                // TAILLE
                // =================================

                TextColumn::make('file_size_mb')

                    ->label(self::tr(
                        'Taille',
                        'Size'
                    ))

                    ->suffix(' MB')

                    ->sortable(),

                // =================================
                // PUBLICATION
                // =================================

                IconColumn::make('is_published')

                    ->label(self::tr(
                        'Publié',
                        'Published'
                    ))

                    ->boolean(),

                // =================================
                // DISPONIBILITE
                // =================================

                IconColumn::make('available')

                    ->label(self::tr(
                        'Téléchargeable',
                        'Downloadable'
                    ))

                    ->state(
                        fn (Release $record): bool =>
                            $record->isAvailable()
                    )

                    ->boolean(),

                // =================================
                // DATE DE PUBLICATION
                // =================================

                TextColumn::make('published_at')

                    ->label(self::tr(
                        'Publication',
                        'Publication'
                    ))

                    ->dateTime('d/m/Y H:i')

                    ->sortable(),

                // =================================
                // DATE D'EXPIRATION
                // =================================

                TextColumn::make('available_until')

                    ->label(self::tr(
                        'Expiration',
                        'Expiration'
                    ))

                    ->dateTime('d/m/Y H:i')

                    ->sortable(),

            ])

            // ========================================
            // ACTIONS ADMINISTRATIVES
            // ========================================

            ->recordActions([

                ViewAction::make(),

                EditAction::make(),
                \App\Filament\Support\TrashAction::make(),

            ])

            // ========================================
            // TRI
            // ========================================

            ->defaultSort(
                'created_at',
                'desc'
            );
    }

    // ============================================
    // ROUTES ADMINISTRATIVES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' =>
                ListReleases::route('/'),

            'create' =>
                CreateRelease::route('/create'),

            'view' =>
                ViewRelease::route('/{record}'),

            'edit' =>
                EditRelease::route('/{record}/edit'),

        ];
    }
}