<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Resources\Testimonials\Pages\ViewTestimonial;
use App\Filament\Support\AdminNavigation;
use App\Filament\Support\FeedbackNavigation;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TestimonialResource extends Resource
{

    // ============================================
    // AUTORISATIONS ADMINISTRATIVES
    // ============================================

    public static function canViewAny(): bool
    {
        return \Illuminate\Support\Facades\Gate::allows(
            'viewAny',
            static::getModel()
        );
    }

    public static function canView(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return \Illuminate\Support\Facades\Gate::allows(
            'view',
            $record
        );
    }

    public static function canCreate(): bool
    {
        return \Illuminate\Support\Facades\Gate::allows(
            'create',
            static::getModel()
        );
    }

    public static function canEdit(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return \Illuminate\Support\Facades\Gate::allows(
            'update',
            $record
        );
    }

    public static function canDelete(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return \Illuminate\Support\Facades\Gate::allows(
            'delete',
            $record
        );
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestore(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }

    public static function canReplicate(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return false;
    }


    protected static ?string $model =
        Testimonial::class;

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-chat-bubble-bottom-center-text';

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
            AdminNavigation::WEBSITE
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return !ReviewResource::canAccess();
    }

    public static function getNavigationLabel(): string
    {
        return FeedbackNavigation::title();
    }

    public static function getModelLabel(): string
    {
        return self::tr(
            'Témoignage',
            'Testimonial'
        );
    }

    public static function getPluralModelLabel(): string
    {
        return self::tr(
            'Témoignages',
            'Testimonials'
        );
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    private static function isAdmin(): bool
    {
        return auth()->check()

            && (bool) auth()->user()->is_admin;
    }













    // ============================================
    // FORMULAIRE
    // ============================================

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('client_name')

                ->label(self::tr(
                    'Nom du client',
                    'Customer name'
                ))

                ->required()

                ->maxLength(255),

            Textarea::make('content')

                ->label(self::tr(
                    'Témoignage',
                    'Testimonial'
                ))

                ->rows(4)

                ->required()

                ->columnSpanFull(),

            FileUpload::make('photo_path')

                // GESTPHAR_TESTIMONIAL_SAFE_UPLOAD_C02

                ->saveUploadedFileUsing(
                    static function (
                        \Filament\Forms\Components\BaseFileUpload $component,
                        \Livewire\Features\SupportFileUploads\TemporaryUploadedFile $file
                    ): string {

                        $user = \Filament\Facades\Filament::auth()
                            ->user();

                        if (
                            !$user instanceof \App\Models\User
                            || !(bool) $user->is_admin
                        ) {
                            throw new
                                \Illuminate\Auth\Access\AuthorizationException(
                                    'GESTPHAR_TESTIMONIAL_UPLOAD_ADMIN_REQUIRED'
                                );
                        }

                        $freshUser = $user->fresh();

                        if (
                            !$freshUser instanceof \App\Models\User
                            || !(bool) $freshUser->is_admin
                        ) {
                            throw new
                                \Illuminate\Auth\Access\AuthorizationException(
                                    'GESTPHAR_TESTIMONIAL_UPLOAD_ADMIN_CHANGED'
                                );
                        }

                        $record = $component->getRecord();

                        if ($record === null) {

                            \Illuminate\Support\Facades\Gate::forUser(
                                $freshUser
                            )->authorize(
                                'create',
                                \App\Models\Testimonial::class
                            );

                        } else {

                            if (
                                !$record instanceof \App\Models\Testimonial
                                || !$record->exists
                                || $record->trashed()
                            ) {
                                throw new
                                    \Illuminate\Auth\Access\AuthorizationException(
                                        'GESTPHAR_TESTIMONIAL_UPLOAD_RECORD_INVALID'
                                    );
                            }

                            $freshRecord = $record->fresh();

                            if (
                                !$freshRecord instanceof \App\Models\Testimonial
                                || $freshRecord->trashed()
                            ) {
                                throw new
                                    \Illuminate\Auth\Access\AuthorizationException(
                                        'GESTPHAR_TESTIMONIAL_UPLOAD_RECORD_INVALID'
                                    );
                            }

                            \Illuminate\Support\Facades\Gate::forUser(
                                $freshUser
                            )->authorize(
                                'update',
                                $freshRecord
                            );
                        }

                        $profile = 'testimonial_photo';

                        $service = app(
                            \App\Services\TrashSafeUploadService::class
                        );

                        $definition = $service->profile(
                            $profile
                        );

                        if (
                            $component->getDiskName()
                                !== $definition['disk']
                            || $component->getDirectory()
                                !== $definition['directory']
                            || $component->getVisibility()
                                !== 'public'
                        ) {
                            throw new \RuntimeException(
                                'GESTPHAR_TESTIMONIAL_UPLOAD_CONFIGURATION_MISMATCH'
                            );
                        }

                        // Preserve the original image validation
                        // before requesting any remote upload.

                        $validator =
                            \Illuminate\Support\Facades\Validator::make(
                                ['photo' => $file],
                                [
                                    'photo' => [
                                        'required',
                                        'file',
                                        'image',
                                        'mimetypes:image/jpeg,image/png,image/webp',
                                        'max:2048',
                                        'dimensions:max_width=4096,max_height=4096',
                                    ],
                                ]
                            );

                        if ($validator->fails()) {

                            throw
                                \Illuminate\Validation\ValidationException::withMessages([
                                    $component->getStatePath() =>
                                        app()->getLocale() === 'en'
                                            ? 'Invalid photo. Use JPEG, PNG or WebP, up to 2 MiB and 4096 x 4096 pixels.'
                                            : 'Photo invalide. Utilisez JPEG, PNG ou WebP, 2 Mio maximum et 4096 x 4096 pixels.',
                                ]);
                        }

                        try {

                            return $service->store(
                                $file,
                                $profile
                            );

                        } catch (\RuntimeException $exception) {

                            throw
                                \Illuminate\Validation\ValidationException::withMessages([
                                    $component->getStatePath() =>
                                        app()->getLocale() === 'en'
                                            ? 'The upload failed. The previous photo is preserved. Please try again.'
                                            : "L'importation a echoue. L'ancienne photo est conservee. Veuillez reessayer.",
                                ]);
                        }
                    }
                )


                ->label(self::tr(
                    'Photo',
                    'Photo'
                ))

                ->disk('public')

                ->directory('testimonials')

                ->visibility('public')

                ->image()

                ->acceptedFileTypes([

                    'image/jpeg',

                    'image/png',

                    'image/webp',

                ])

                ->maxSize(2048)

                ->rules([

                    'dimensions:max_width=4096,max_height=4096',

                ])

                ->preventFilePathTampering()

                ->nullable(),

            Toggle::make('is_published')

                ->label(self::tr(
                    'Publié',
                    'Published'
                ))

                ->default(false),

        ]);
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('client_name')

                    ->label(self::tr(
                        'Client',
                        'Customer'
                    ))

                    ->searchable(),

                TextColumn::make('content')

                    ->label(self::tr(
                        'Témoignage',
                        'Testimonial'
                    ))

                    ->limit(50),

                IconColumn::make('is_published')

                    ->label(self::tr(
                        'Publié',
                        'Published'
                    ))

                    ->boolean(),

                TextColumn::make('created_at')

                    ->label(self::tr(
                        'Date',
                        'Date'
                    ))

                    ->dateTime('d/m/Y')

                    ->sortable(),

            ])

            ->defaultSort('created_at', 'desc');
    }

    // ============================================
    // ROUTES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' =>
                ListTestimonials::route('/'),

            'create' =>
                CreateTestimonial::route('/create'),

            'view' =>
                ViewTestimonial::route('/{record}'),

            'edit' =>
                EditTestimonial::route('/{record}/edit'),

        ];
    }
}