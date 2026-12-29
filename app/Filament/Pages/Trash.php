<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\TrashService;
use App\Services\TrashAuthorizationService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Throwable;

class Trash extends Page
{
    // ============================================
    // CONFIGURATION DE LA PAGE
    // ============================================

    protected static ?string $slug = 'corbeille';

    protected static string | BackedEnum | null $navigationIcon =
        'heroicon-o-trash';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.trash';

    // ============================================
    // ETAT DE L'INTERFACE
    // ============================================

    public string $search = '';

    #[\Livewire\Attributes\Locked]
    public string $module = 'all';

    #[\Livewire\Attributes\Locked]
    public string $expiration = 'all';

    #[\Livewire\Attributes\Locked]
    public int $currentPage = 1;

    #[\Livewire\Attributes\Locked]
    public int $perPage = 12;

    #[\Livewire\Attributes\Locked]
    public array $selected = [];

    #[\Livewire\Attributes\Locked]
    public bool $selectionMode = false;

    #[\Livewire\Attributes\Locked]
    public bool $detailsOpen = false;

    #[\Livewire\Attributes\Locked]
    public ?array $details = null;

    // GESTPHAR_INDIVIDUAL_CONFIRMATION_C02

    #[\Livewire\Attributes\Locked]
    public ?array $deletionTarget = null;

    #[\Livewire\Attributes\Locked]
    public bool $deletionConfirmationOpen = false;

    // GESTPHAR_BULK_CONFIRMATION_C03

    #[\Livewire\Attributes\Locked]
    public array $bulkDeletionTargets = [];

    #[\Livewire\Attributes\Locked]
    public bool $bulkDeletionConfirmationOpen = false;



    // ============================================
    // TRADUCTIONS
    // ============================================

    public static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Filament\Support\AdminNavigation::label(\App\Filament\Support\AdminNavigation::SYSTEM);
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Corbeille',
            'Trash'
        );
    }

    public function getTitle(): string
    {
        return self::tr(
            'Corbeille générale',
            'General trash'
        );
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return app(
            TrashAuthorizationService::class
        )->canAccess(

            $user instanceof User
                ? $user
                : null

        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    private function authorizeTrash(): void
    {
        abort_unless(
            static::canAccess(),
            403
        );
    }

    // ============================================
    // INITIALISATION
    // ============================================

    public function mount(): void
    {
        $this->authorizeTrash();

        $this->perPage = (int) config(
            'trash.interface.pagination',
            12
        );
    }

    private function service(): TrashService
    {
        $this->authorizeTrash();

        return app(TrashService::class);
    }

    // ============================================
    // STATISTIQUES
    // ============================================

    #[Computed]
    public function statistics(): array
    {
        return $this->service()->statistics();
    }

    // ============================================
    // ELEMENTS DE LA CORBEILLE
    // ============================================

    #[Computed]
    public function records(): LengthAwarePaginator
    {
        return $this->service()->paginate(

            mb_substr($this->search, 0, 200),

            $this->module,

            $this->expiration,

            max(1, $this->currentPage),

            $this->perPage

        );
    }

    // ============================================
    // ACTUALISATION DES DONNEES
    // ============================================

    private function refreshTrash(): void
    {
        unset($this->statistics);
        unset($this->records);

        $this->selected = [];

        $this->currentPage = 1;
    }

    // ============================================
    // RECHERCHE
    // ============================================

    public function updatedSearch(): void
    {
        $this->authorizeTrash();

        $this->search = mb_substr(
            $this->search,
            0,
            200
        );

        $this->refreshTrash();
    }

    // ============================================
    // FILTRE PAR MODULE
    // ============================================

    public function chooseModule(string $module): void
    {
        $this->authorizeTrash();

        if (!in_array($module, [
            'all',
            'reviews',
            'testimonials',
            'media',
            'releases',
        ], true)) {

            return;
        }

        $this->module = $module;

        $this->refreshTrash();
    }

    // ============================================
    // FILTRE PAR EXPIRATION
    // ============================================

    public function chooseExpiration(
        string $expiration
    ): void {

        $this->authorizeTrash();

        if (!in_array($expiration, [
            'all',
            'active',
            'expiring_soon',
            'expired',
        ], true)) {

            return;
        }

        $this->expiration = $expiration;

        $this->refreshTrash();
    }

    // ============================================
    // REINITIALISATION DES FILTRES
    // ============================================

    public function resetFilters(): void
    {
        $this->authorizeTrash();

        $this->search = '';

        $this->module = 'all';

        $this->expiration = 'all';

        $this->refreshTrash();
    }

    // ============================================
    // PAGINATION
    // ============================================

    public function previousPage(): void
    {
        $this->authorizeTrash();

        $this->currentPage = max(
            1,
            $this->currentPage - 1
        );

        unset($this->records);
    }

    public function nextPage(): void
    {
        $this->authorizeTrash();

        $this->currentPage = min(

            $this->records->lastPage(),

            $this->currentPage + 1

        );

        unset($this->records);
    }

    public function changePerPage(int $value): void
    {
        $this->authorizeTrash();

        if (!in_array(
            $value,
            [12, 24, 48],
            true
        )) {

            return;
        }

        $this->perPage = $value;

        $this->refreshTrash();
    }

    // ============================================
    // MODE SELECTION
    // ============================================

    public function toggleSelectionMode(): void
    {
        $this->authorizeTrash();

        $this->selectionMode =
            !$this->selectionMode;

        if (!$this->selectionMode) {

            $this->selected = [];
        }
    }

    public function toggleSelection(string $key): void
    {
        $this->authorizeTrash();

        if (!$this->selectionMode) {
            return;
        }

        $visible = $this->records

            ->getCollection()

            ->pluck('key')

            ->all();

        if (!in_array(
            $key,
            $visible,
            true
        )) {

            return;
        }

        if (in_array(
            $key,
            $this->selected,
            true
        )) {

            $this->selected = array_values(

                array_filter(

                    $this->selected,

                    fn ($value): bool =>
                        $value !== $key

                )

            );

            return;
        }

        if (count($this->selected) >= 100) {
            return;
        }

        $this->selected[] = $key;
    }

    public function setItemSelected(
        string $key,
        bool $checked
    ): void {

        $this->authorizeTrash();

        if (!$this->selectionMode) {
            return;
        }

        $visible = $this->records
            ->getCollection()
            ->pluck('key')
            ->all();

        if (!in_array($key, $visible, true)) {
            return;
        }

        if (!$checked) {

            $this->selected = array_values(
                array_filter(
                    $this->selected,
                    static fn ($value): bool =>
                        $value !== $key
                )
            );

            return;
        }

        if (in_array($key, $this->selected, true)) {
            return;
        }

        $maximum = max(
            1,
            (int) config(
                'trash.restore.maximum_bulk_items',
                100
            )
        );

        if (count($this->selected) >= $maximum) {
            return;
        }

        $this->selected[] = $key;
    }

    public function selectVisible(): void
    {
        $this->authorizeTrash();

        if (!$this->selectionMode) {
            return;
        }

        $keys = $this->records

            ->getCollection()

            ->pluck('key')

            ->all();

        $this->selected = array_slice(

            array_values(

                array_unique(

                    array_merge(
                        $this->selected,
                        $keys
                    )

                )

            ),

            0,

            100

        );
    }

    public function clearSelection(): void
    {
        $this->authorizeTrash();

        $this->selected = [];
    }

    // ============================================
    // CONSULTATION D'UN ELEMENT
    // ============================================

    public function openDetails(
        string $resource,
        int $id
    ): void {

        $this->authorizeTrash();

        try {

            $this->details = $this->service()->find(
                $resource,
                $id
            );

            $this->detailsOpen = true;

        } catch (Throwable $exception) {

            report($exception);

            Notification::make()

                ->title(self::tr(
                    'Élément indisponible',
                    'Item unavailable'
                ))

                ->danger()

                ->send();
        }
    }

    public function closeDetails(): void
    {
        $this->authorizeTrash();

        $this->detailsOpen = false;

        $this->details = null;
    }

    // ============================================
    // RESTAURATION INDIVIDUELLE
    // ============================================

    public function restoreItem(
        string $resource,
        int $id
    ): void {

        $this->authorizeTrash();

        try {

            $this->service()->restore(
                $resource,
                $id
            );

            $this->closeDetails();

            $this->refreshTrash();

            Notification::make()

                ->title(self::tr(
                    'Élément restauré',
                    'Item restored'
                ))

                ->body(self::tr(
                    'L’élément est de nouveau disponible.',
                    'The item is available again.'
                ))

                ->success()

                ->send();

        } catch (Throwable $exception) {

            report($exception);

            Notification::make()

                ->title(self::tr(
                    'Restauration impossible',
                    'Restoration failed'
                ))

                ->danger()

                ->send();
        }
    }

    // ============================================
    // RESTAURATION GROUPEE
    // ============================================

    public function restoreSelected(): void
    {
        $this->authorizeTrash();

        if ($this->selected === []) {

            Notification::make()

                ->title(self::tr(
                    'Aucun élément sélectionné',
                    'No items selected'
                ))

                ->warning()

                ->send();

            return;
        }

        try {

            $result = $this->service()->restoreBulk(
                $this->selected
            );

            $count = (int) $result['restored_count'];

            $this->selectionMode = false;

            $this->closeDetails();

            $this->refreshTrash();

            Notification::make()

                ->title(self::tr(
                    'Restauration groupée réussie',
                    'Bulk restoration successful'
                ))

                ->body(self::tr(
                    "{$count} élément(s) restauré(s).",
                    "{$count} item(s) restored."
                ))

                ->success()

                ->send();

        } catch (ValidationException $exception) {

            Notification::make()

                ->title(self::tr(
                    'Sélection invalide',
                    'Invalid selection'
                ))

                ->warning()

                ->send();

        } catch (Throwable $exception) {

            report($exception);

            Notification::make()

                ->title(self::tr(
                    'Restauration groupée impossible',
                    'Bulk restoration failed'
                ))

                ->danger()

                ->send();
        }
    }

    // ============================================
    // ACTUALISATION MANUELLE
    // ============================================


    // ============================================
    // SUPPRESSION DEFINITIVE INDIVIDUELLE
    // ============================================

    #[Computed]
    public function permanentDeletionAvailable(): bool
    {
        $user = Filament::auth()->user();

        if (
            !$user instanceof User

            || !static::canAccess()

            || !app(
                \App\Services\TrashDeletionService::class
            )->enabled()
        ) {
            return false;
        }

        try {

            app(TrashAuthorizationService::class)
                ->authorizeForceDelete($user, false);

            return true;

        } catch (
            \Illuminate\Auth\Access\AuthorizationException
            $exception
        ) {

            return false;
        }
    }

    #[Computed]
    public function deletionConfirmationWord(): string
    {
        $this->authorizeTrash();

        return app(
            \App\Services\TrashDeletionService::class
        )->confirmationWord();
    }

    private function authorizeIndividualDeletion(): void
    {
        $this->authorizeTrash();

        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User,
            403
        );

        abort_unless(
            app(
                \App\Services\TrashDeletionService::class
            )->enabled(),
            403
        );

        app(TrashAuthorizationService::class)
            ->authorizeForceDelete($user, false);
    }

    public function openDeletionConfirmation(
        string $resource,
        int $id
    ): void {

        $this->authorizeIndividualDeletion();

        $this->clearBulkDeletionConfirmation();

        $this->clearDeletionConfirmation();

        if (
            $id < 1

            || !in_array(
                $resource,
                ['media', 'reviews', 'testimonials'],
                true
            )
        ) {
            abort(422);
        }

        try {

            $item = $this->service()->find(
                $resource,
                $id
            );

            if (!is_array($item)) {

                throw new \RuntimeException(
                    'GESTPHAR_TRASH_ITEM_UNAVAILABLE'
                );
            }

            $this->closeDetails();

            $this->deletionTarget = [
                'resource' => $resource,
                'id' => $id,
                'title' => (string) ($item['title'] ?? ''),
            ];

            $this->deletionConfirmationOpen = true;

        } catch (\Throwable $exception) {

            $this->clearDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Élément indisponible',
                    'Item unavailable'
                ))
                ->danger()
                ->send();
        }
    }

    private function clearDeletionConfirmation(): void
    {
        $this->deletionConfirmationOpen = false;

        $this->deletionTarget = null;

        $this->resetValidation([
            'password',
            'confirmation',
            'selection',
        ]);
    }

    public function cancelDeletionConfirmation(): void
    {
        $this->authorizeTrash();

        $this->clearDeletionConfirmation();
    }

    public function confirmIndividualDeletion(
        #[\SensitiveParameter]
        string $password,
        string $confirmation
    ): bool {

        $this->authorizeIndividualDeletion();

        if (
            !$this->deletionConfirmationOpen

            || $this->deletionTarget === null
        ) {
            abort(422);
        }

        $target = $this->deletionTarget;

        $this->resetValidation([
            'password',
            'confirmation',
            'selection',
        ]);

        try {

            $result = app(
                \App\Services\TrashDeletionService::class
            )->delete(
                $target['resource'],
                $target['id'],
                $password,
                $confirmation
            );

        } catch (
            \Illuminate\Validation\ValidationException
            $exception
        ) {

            return $this->handleDeletionValidation($exception);

        } catch (
            \Illuminate\Auth\Access\AuthorizationException
            $exception
        ) {

            $this->clearDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Suppression non autorisée',
                    'Deletion not authorized'
                ))
                ->danger()
                ->send();

            return false;

        } catch (\Throwable $exception) {

            $this->clearDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Suppression impossible',
                    'Deletion failed'
                ))
                ->danger()
                ->send();

            return false;

        } finally {

            unset($password, $confirmation);
        }

        // Verification du resultat retourne
        // par le moteur de suppression.

        if (
            ($result['success'] ?? false) !== true

            || ($result['deleted_count'] ?? 0) !== 1

            || ($result['files_preserved'] ?? false) !== true

            || ($result['deleted_files'] ?? -1) !== 0
        ) {

            $this->clearDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Résultat de suppression inattendu',
                    'Unexpected deletion result'
                ))
                ->body(self::tr(
                    'Actualisez la corbeille avant de réessayer.',
                    'Refresh the trash before trying again.'
                ))
                ->danger()
                ->send();

            return false;
        }

        $this->resetDeletionState();

        try {

            $this->refreshTrash();

        } catch (\Throwable $exception) {

            Notification::make()
                ->title(self::tr(
                    'Élément supprimé définitivement',
                    'Item permanently deleted'
                ))
                ->body(self::tr(
                    'Actualisez la page pour mettre à jour la corbeille.',
                    'Refresh the page to update the trash.'
                ))
                ->warning()
                ->send();

            return true;
        }

        Notification::make()
            ->title(self::tr(
                'Élément supprimé définitivement',
                'Item permanently deleted'
            ))
            ->success()
            ->send();

        return true;
    }


    // ============================================
    // SUPPRESSION DEFINITIVE GROUPEE
    // ============================================

    #[Computed]
    public function bulkPermanentDeletionAvailable(): bool
    {
        $user = Filament::auth()->user();

        if (
            !$user instanceof User

            || !static::canAccess()

            || !app(
                \App\Services\TrashDeletionService::class
            )->enabled()

            || config('trash.force_delete.bulk_enabled') !== true
        ) {
            return false;
        }

        try {

            app(TrashAuthorizationService::class)
                ->authorizeForceDelete($user, true);

            return true;

        } catch (
            \Illuminate\Auth\Access\AuthorizationException
            $exception
        ) {

            return false;
        }
    }

    private function authorizeBulkDeletion(): void
    {
        $this->authorizeTrash();

        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User,
            403
        );

        abort_unless(
            app(
                \App\Services\TrashDeletionService::class
            )->enabled(),
            403
        );

        abort_unless(
            config('trash.force_delete.bulk_enabled') === true,
            403
        );

        app(TrashAuthorizationService::class)
            ->authorizeForceDelete($user, true);
    }

    private function clearBulkDeletionConfirmation(): void
    {
        $this->bulkDeletionTargets = [];

        $this->bulkDeletionConfirmationOpen = false;

        $this->resetValidation([
            'password',
            'confirmation',
            'selection',
        ]);
    }

    public function cancelBulkDeletionConfirmation(): void
    {
        $this->authorizeTrash();

        $this->clearBulkDeletionConfirmation();
    }

    public function openBulkDeletionConfirmation(): void
    {
        // GESTPHAR_BULK_SELECTION_D02

        $this->authorizeBulkDeletion();

        $this->clearDeletionConfirmation();

        $this->clearBulkDeletionConfirmation();

        $selection = $this->selected;

        $maximum = app(
            \App\Services\TrashDeletionService::class
        )->maximumBulkItems();

        if (
            !is_array($selection)
            || $selection === []
            || count($selection) > $maximum
        ) {
            $this->addError(
                'selection',
                self::tr(
                    'Selection invalide ou trop importante.',
                    'Invalid selection or too many items.'
                )
            );

            return;
        }

        $targets = [];

        foreach ($selection as $key) {

            if (
                !is_string($key)

                || !preg_match(
                    '/^(media|reviews|testimonials):([1-9][0-9]*)$/D',
                    $key,
                    $matches
                )
            ) {
                $this->addError(
                    'selection',
                    self::tr(
                        'Selection invalide.',
                        'Invalid selection.'
                    )
                );

                return;
            }

            $resource = $matches[1];

            $id = filter_var(
                $matches[2],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if (
                $id === false
                || (string) $id !== $matches[2]
            ) {
                $this->addError(
                    'selection',
                    self::tr(
                        'Identifiant invalide.',
                        'Invalid identifier.'
                    )
                );

                return;
            }

            $targets[$resource . ':' . $id] = [
                'resource' => $resource,
                'id' => $id,
            ];
        }

        ksort($targets);

        try {

            foreach ($targets as $target) {

                $item = $this->service()->find(
                    $target['resource'],
                    $target['id']
                );

                if (!is_array($item)) {
                    throw new \RuntimeException(
                        'GESTPHAR_BULK_TARGET_UNAVAILABLE'
                    );
                }
            }

        } catch (\Throwable $exception) {

            $this->clearBulkDeletionConfirmation();

            $this->addError(
                'selection',
                self::tr(
                    'Un ou plusieurs elements sont indisponibles.',
                    'One or more items are unavailable.'
                )
            );

            return;
        }

        $this->closeDetails();

        $this->bulkDeletionTargets = array_values($targets);

        $this->bulkDeletionConfirmationOpen = true;
    }

    public function confirmBulkDeletion(
        #[\SensitiveParameter]
        string $password,
        string $confirmation
    ): bool {

        $this->authorizeBulkDeletion();

        if (
            !$this->bulkDeletionConfirmationOpen

            || $this->bulkDeletionTargets === []
        ) {
            abort(422);
        }

        $targets = $this->bulkDeletionTargets;

        $expectedCount = count($targets);

        $this->resetValidation([
            'password',
            'confirmation',
            'selection',
        ]);

        try {

            $result = app(
                \App\Services\TrashDeletionService::class
            )->deleteBulk(
                array_map(
                    static fn (array $target): string =>
                        $target['resource'] . ':' . $target['id'],
                    $targets
                ),
                $password,
                $confirmation
            );

        } catch (
            \Illuminate\Validation\ValidationException
            $exception
        ) {

            return $this->handleDeletionValidation($exception);

        } catch (
            \Illuminate\Auth\Access\AuthorizationException
            $exception
        ) {

            $this->clearBulkDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Suppression non autorisée',
                    'Deletion not authorized'
                ))
                ->danger()
                ->send();

            return false;

        } catch (\Throwable $exception) {

            $this->clearBulkDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Suppression groupée impossible',
                    'Bulk deletion failed'
                ))
                ->danger()
                ->send();

            return false;

        } finally {

            unset($password, $confirmation);
        }

        if (
            ($result['success'] ?? false) !== true

            || ($result['deleted_count'] ?? 0)
                !== $expectedCount

            || ($result['files_preserved'] ?? false)
                !== true

            || ($result['deleted_files'] ?? -1) !== 0
        ) {

            $this->clearBulkDeletionConfirmation();

            Notification::make()
                ->title(self::tr(
                    'Résultat de suppression inattendu',
                    'Unexpected deletion result'
                ))
                ->body(self::tr(
                    'Actualisez la corbeille avant de réessayer.',
                    'Refresh the trash before trying again.'
                ))
                ->danger()
                ->send();

            return false;
        }

        $this->resetDeletionState();

        try {

            $this->refreshTrash();

        } catch (\Throwable $exception) {

            Notification::make()
                ->title(self::tr(
                    'Suppression groupée terminée',
                    'Bulk deletion completed'
                ))
                ->body(self::tr(
                    'Actualisez la page pour mettre à jour la corbeille.',
                    'Refresh the page to update the trash.'
                ))
                ->warning()
                ->send();

            return true;
        }

        Notification::make()
            ->title(self::tr(
                'Suppression groupée terminée',
                'Bulk deletion completed'
            ))
            ->body(
                $expectedCount . ' ' . self::tr(
                    'élément(s) supprimé(s) définitivement.',
                    'item(s) permanently deleted.'
                )
            )
            ->success()
            ->send();

        return true;
    }


    // GESTPHAR_CONFIRMATION_ERRORS_C04

    private function handleDeletionValidation(
        \Illuminate\Validation\ValidationException $exception
    ): bool {

        $this->resetValidation([
            'password',
            'confirmation',
            'selection',
        ]);

        $errors = $exception->errors();

        $displayed = false;

        foreach ([
            'password',
            'confirmation',
            'selection',
        ] as $field) {

            if (!isset($errors[$field][0])) {
                continue;
            }

            $message = $errors[$field][0];

            if (!is_string($message) || trim($message) === '') {
                continue;
            }

            $this->addError(
                $field,
                $message
            );

            $displayed = true;
        }

        if (!$displayed) {

            $this->addError(
                'confirmation',
                self::tr(
                    'Confirmation impossible. Veuillez réessayer.',
                    'Confirmation failed. Please try again.'
                )
            );
        }

        return false;
    }

    private function resetDeletionState(): void
    {
        $this->clearDeletionConfirmation();

        $this->clearBulkDeletionConfirmation();

        $this->selected = [];

        $this->resetValidation([
            'password',
            'confirmation',
            'selection',
        ]);
    }


    public function deletionPasswordStatus(): array
    {
        // GESTPHAR_LOCKOUT_UI_F04

        $user = \Filament\Facades\Filament::auth()->user();

        abort_unless(
            $user instanceof \App\Models\User,
            403
        );

        abort_unless(
            $this->deletionConfirmationOpen
                || $this->bulkDeletionConfirmationOpen,
            403
        );

        $authorization = app(
            \App\Services\TrashAuthorizationService::class
        );

        $authorization->authorizeForceDelete(
            $user,
            $this->bulkDeletionConfirmationOpen
        );

        $status = $authorization
            ->passwordLockoutStatus($user);

        return [
            'blocked' =>
                (bool) $status['blocked'],

            'remaining_attempts' =>
                max(0, (int) $status['remaining_attempts']),

            'retry_after' =>
                max(0, (int) $status['retry_after']),
        ];
    }

    public function reloadTrash(): void
    {
        $this->authorizeTrash();

        $this->closeDetails();

        $this->refreshTrash();
    }
}