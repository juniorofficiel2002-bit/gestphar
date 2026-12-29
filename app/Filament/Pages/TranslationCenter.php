<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Translations\TranslationResource;
use App\Jobs\TranslateTextJob;
use App\Services\TranslationManagementService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;
use BackedEnum;
use UnitEnum;
use Throwable;

class TranslationCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-language';


    protected static ?int $navigationSort = 40;

    protected static ?string $slug =
        'translation-center';

    protected string $view =
        'filament.pages.translation-center';

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationLabel(): string
    {
        return tr('Centre de traduction');
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Filament\Support\AdminNavigation::label(
            \App\Filament\Support\AdminNavigation::CONFIGURATION
        );
    }

    public function getTitle(): string
    {
        return tr('Centre de traduction automatique');
    }

    public function getSubheading(): ?string
    {
        return tr(
            'Supervisez les langues, les traductions et la consommation du moteur de traduction GESTPHAR.'
        );
    }

    // ============================================
    // SECURITE ADMINISTRATIVE
    // ============================================

    public static function canAccess(): bool
    {
        return auth()->check()

            && (bool) auth()->user()->is_admin;
    }

    private function authorizeAdministrator(): void
    {
        abort_unless(
            static::canAccess(),
            403
        );
    }

    public function mount(): void
    {
        $this->authorizeAdministrator();
    }

    // ============================================
    // SERVICE DE GESTION
    // ============================================

    private function management(): TranslationManagementService
    {
        return app(
            TranslationManagementService::class
        );
    }

    // ============================================
    // STATISTIQUES
    // ============================================

    public function getStatistics(): array
    {
        $this->authorizeAdministrator();

        return $this->management()
            ->statistics();
    }

    // ============================================
    // LANGUES CIBLES
    // ============================================

    public function getTargetLocales(): array
    {
        $this->authorizeAdministrator();

        $locales = config(
            'translation.supported_locales',
            []
        );

        unset(
            $locales[
                config(
                    'translation.source_locale',
                    'fr'
                )
            ]
        );

        return $locales;
    }

    // ============================================
    // TRADUCTIONS MANQUANTES
    // ============================================

    public function getMissingTexts(
        string $locale
    ): array {

        $this->authorizeAdministrator();

        return array_slice(

            $this->management()
                ->missingTexts($locale),

            0,

            20

        );
    }

    // ============================================
    // DISPONIBILITE DU PRECHARGEMENT
    // ============================================

    public function canWarmup(): bool
    {
        return static::canAccess()

            && Schema::hasTable('translations')

            && (bool) config(
                'translation.enabled',
                false
            )

            && config('translation.provider') === 'google'

            && filled(
                config('translation.google.api_key')
            )

            && !in_array(
                config('queue.default'),
                ['sync', 'null'],
                true
            );
    }

    // ============================================
    // ACTIONS ADMINISTRATIVES
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            Action::make('refresh')
                ->label(tr('Actualiser'))
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (): void {

                    $this->authorizeAdministrator();

                    Notification::make()
                        ->title(
                            tr('Statistiques actualisées')
                        )
                        ->success()
                        ->send();

                }),

            Action::make('translations')
                ->label(tr('Gérer les traductions'))
                ->icon('heroicon-o-language')
                ->color('info')
                ->visible(
                    fn (): bool =>
                        TranslationResource::canViewAny()
                )
                ->url(
                    fn (): string =>
                        TranslationResource::getUrl('index')
                ),

            Action::make('warmup')
                ->label(tr('Précharger les traductions'))
                ->icon('heroicon-o-bolt')
                ->color('primary')
                ->visible(
                    fn (): bool =>
                        $this->canWarmup()
                )
                ->schema([

                    Select::make('locale')
                        ->label(tr('Langue cible'))
                        ->options(
                            fn (): array =>
                                $this->getTargetLocales()
                        )
                        ->default('en')
                        ->required(),

                    Select::make('limit')
                        ->label(
                            tr('Nombre maximal de textes')
                        )
                        ->options([

                            10 => '10',

                            25 => '25',

                            50 => '50',

                            100 => '100',

                        ])
                        ->default(25)
                        ->required(),

                ])
                ->requiresConfirmation()
                ->modalHeading(
                    tr('Préchargement des traductions')
                )
                ->modalDescription(
                    tr(
                        'Les textes manquants seront placés dans la file d’attente. Cette opération peut consommer le quota de traduction externe.'
                    )
                )
                ->modalSubmitActionLabel(
                    tr('Lancer le préchargement')
                )
                ->action(
                    fn (array $data) =>
                        $this->warmup($data)
                ),

        ];
    }

    // ============================================
    // PRECHARGEMENT ADMINISTRATIF
    // ============================================

    public function warmup(array $data): void
    {
        $this->authorizeAdministrator();

        abort_unless(
            $this->canWarmup(),
            403
        );

        $locale = $data['locale'] ?? null;

        $limit = filter_var(
            $data['limit'] ?? null,
            FILTER_VALIDATE_INT
        );

        abort_unless(

            is_string($locale)

            && array_key_exists(
                $locale,
                $this->getTargetLocales()
            )

            && in_array(
                $limit,
                [10, 25, 50, 100],
                true
            ),

            422

        );

        $texts = array_slice(

            $this->management()
                ->missingTexts($locale),

            0,

            $limit

        );

        if ($texts === []) {

            Notification::make()
                ->title(
                    tr('Toutes les traductions sont disponibles.')
                )
                ->success()
                ->send();

            return;
        }

        $requested = 0;

        try {

            foreach ($texts as $text) {

                TranslateTextJob::dispatch(
                    $text,
                    $locale
                );

                $requested++;
            }

            Notification::make()

                ->title(
                    tr('Préchargement demandé')
                )

                ->body(
                    tr(
                        ':count demandes de traduction ont été soumises.',
                        [
                            'count' => $requested,
                        ]
                    )
                )

                ->success()

                ->send();

        } catch (Throwable) {

            Notification::make()

                ->title(
                    tr('Préchargement interrompu')
                )

                ->body(
                    tr(
                        ':count demandes ont été soumises avant l’interruption.',
                        [
                            'count' => $requested,
                        ]
                    )
                )

                ->danger()

                ->send();
        }
    }
}