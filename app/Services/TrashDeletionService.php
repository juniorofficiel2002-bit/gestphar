<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Media;
use App\Models\Review;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TrashDeletionService
{

    // ============================================
    // CONTEXTE INTERNE DE SUPPRESSION
    // ============================================

    private static ?Model $authorizedDeletionRecord = null;

    // ============================================
    // VERIFICATION DU CONTEXTE
    // ============================================

    public static function isDeletionAuthorized(
        Model $record
    ): bool {

        return self::$authorizedDeletionRecord === $record

            && config('trash.enabled', false) === true

            && config(
                'trash.force_delete.enabled',
                false
            ) === true

            && $record->exists

            && $record->trashed()

            && $record->getConnection()
                ->transactionLevel() > 0;
    }

    // ============================================
    // EXECUTION DE LA SUPPRESSION AUTORISEE
    // ============================================

    private function executeAuthorizedDeletion(
        User $user,
        Model $record
    ): void {

        $this->assertConnection($record);

        app(TrashAuthorizationService::class)
            ->authorizeForceDeleteRecord(
                $user,
                $record
            );

        if (self::$authorizedDeletionRecord !== null) {

            throw new RuntimeException(
                'GESTPHAR_NESTED_DELETION_DENIED'
            );
        }

        self::$authorizedDeletionRecord = $record;

        try {

            if ($record->forceDelete() !== true) {

                throw new RuntimeException(
                    'GESTPHAR_TRASH_FORCE_DELETE_FAILED'
                );
            }

        } finally {

            self::$authorizedDeletionRecord = null;
        }
    }


    // ============================================
    // RESSOURCES AUTORISEES
    // ============================================

    private const ALLOWED_MODELS = [
        'reviews' => Review::class,
        'testimonials' => Testimonial::class,
        'media' => Media::class,
    ];

    // ============================================
    // ACTIVATION DU SERVICE
    // ============================================

    public function enabled(): bool
    {
        return config('trash.enabled', false) === true

            && config(
                'trash.force_delete.enabled',
                false
            ) === true;
    }

    // ============================================
    // CONFIGURATION DE SECURITE
    // ============================================

    public function maximumAttempts(): int
    {
        return app(
            TrashAuthorizationService::class
        )->maximumAttempts();
    }

    public function lockoutSeconds(): int
    {
        return app(
            TrashAuthorizationService::class
        )->lockoutSeconds();
    }

    public function maximumBulkItems(): int
    {
        return max(
            1,
            min(
                50,
                (int) config(
                    'trash.force_delete.maximum_bulk_items',
                    50
                )
            )
        );
    }

    public function confirmationWord(): string
    {
        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        $expected = $locale === 'en'
            ? 'DELETE'
            : 'SUPPRIMER';

        $configured = config(
            "trash.force_delete.confirmation_words.{$locale}",
            $expected
        );

        if ($configured !== $expected) {

            throw new \RuntimeException(
                'GESTPHAR_INVALID_DELETION_CONFIRMATION_CONFIGURATION'
            );
        }

        return $expected;
    }

    // ============================================
    // ADMINISTRATEUR AUTHENTIFIE
    // ============================================

    private function administrator(): User
    {
        $user = Auth::user();

        if (
            !$user instanceof User

            || !$user->is_admin

            || !$user->exists
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_ADMIN_REQUIRED'
            );
        }

        $freshUser = User::query()
            ->find($user->getKey());

        if (
            !$freshUser instanceof User
            || !$freshUser->is_admin
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_ADMIN_REQUIRED'
            );
        }

        return $freshUser;
    }

    // ============================================
    // AUTORISATION GENERALE
    // ============================================

    private function authorizeDeletion(): User
    {
        if (!$this->enabled()) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_DELETION_DISABLED'
            );
        }

        $user = $this->administrator();

        if (!app(
            TrashAuthorizationService::class
        )->canAccess($user)) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_ACCESS_DENIED'
            );
        }

        return $user;
    }

    // ============================================
    // CLE DE LIMITATION DES TENTATIVES
    // ============================================



    // ============================================
    // ETAT DU BLOCAGE
    // ============================================

    public function lockoutStatus(): array
    {
        // GESTPHAR_RATE_LIMIT_F02_F03

        return app(
            TrashAuthorizationService::class
        )->passwordLockoutStatus(
            $this->administrator()
        );
    }

    // ============================================
    // VERIFICATION DU MOT DE PASSE
    // ============================================



    // ============================================
    // CONFIRMATION TEXTUELLE
    // ============================================



    // ============================================
    // VALIDATION DES RESSOURCES
    // ============================================

    private function modelClass(
        string $resource
    ): string {

        if (!isset(
            self::ALLOWED_MODELS[$resource]
        )) {

            throw ValidationException::withMessages([
                'selection' =>
                    'GESTPHAR_TRASH_RESOURCE_NOT_ALLOWED',
            ]);
        }

        $class = self::ALLOWED_MODELS[$resource];

        $configuration = config(
            "trash.resources.{$resource}",
            []
        );

        if (
            ($configuration['enabled'] ?? false)
                !== true

            || ($configuration['model'] ?? null)
                !== $class
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_RESOURCE_DISABLED'
            );
        }

        return $class;
    }

    // ============================================
    // VALIDATION DE LA SELECTION
    // ============================================

    private function validateSelection(
        array $selection
    ): array {

        if (
            count($selection) === 0

            || count($selection)
                > $this->maximumBulkItems()
        ) {

            throw ValidationException::withMessages([
                'selection' =>
                    'GESTPHAR_TRASH_INVALID_SELECTION',
            ]);
        }

        $items = [];

        foreach ($selection as $key) {

            if (
                !is_string($key)

                || !preg_match(
                    '/^(reviews|testimonials|media):([1-9][0-9]*)$/D',
                    $key,
                    $matches
                )
            ) {

                throw ValidationException::withMessages([
                    'selection' =>
                        'GESTPHAR_TRASH_INVALID_ITEM',
                ]);
            }

            $resource = $matches[1];

            $id = filter_var(
                $matches[2],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                    ],
                ]
            );

            if ($id === false) {

                throw ValidationException::withMessages([
                    'selection' =>
                        'GESTPHAR_TRASH_INVALID_ID',
                ]);
            }

            $this->modelClass($resource);

            $items[$resource . ':' . $id] = [
                'resource' => $resource,
                'id' => $id,
            ];
        }

        ksort($items);

        return array_values($items);
    }

    // ============================================
    // CHARGEMENT D'UN ELEMENT SUPPRIME
    // ============================================

    private function findTrashed(
        string $resource,
        int $id
    ): Model {

        $class = $this->modelClass($resource);

        return $class::onlyTrashed()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    // ============================================
    // PROTECTION DE LA CONNEXION SQL
    // ============================================

    private function assertConnection(
        Model $record
    ): void {

        $connection = DB::connection();

        if (
            $record->getConnection() !== $connection

            || (new AuditLog())->getConnection()
                !== $connection

            || $connection->transactionLevel() < 1
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_TRANSACTION_MISMATCH'
            );
        }
    }

    // ============================================
    // DISPONIBILITE DU JOURNAL
    // ============================================

    private function assertAuditAvailable(): void
    {
        if (
            config('trash.audit.enabled') !== true

            || config('trash.audit.log_force_delete') !== true
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_AUDIT_REQUIRED'
            );
        }

        if (!DB::connection()
            ->getSchemaBuilder()
            ->hasTable('audit_logs')) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_AUDIT_UNAVAILABLE'
            );
        }
    }

    // ============================================
    // VERIFICATION DU JOURNAL INDIVIDUEL
    // ============================================

    private function assertDeletionAudit(
        User $user,
        Model $record,
        int $lastAuditId
    ): void {

        // GESTPHAR_TRANSACTIONAL_AUDIT_D03

        $this->assertConnection($record);

        $this->assertAuditAvailable();

        $connection = $record->getConnection();

        if (!$connection->getPdo()->inTransaction()) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_AUDIT_TRANSACTION_REQUIRED'
            );
        }

        $logs = AuditLog::query()
            ->useWritePdo()

            ->where('id', '>', $lastAuditId)

            ->where('action', 'record.deleted')

            ->whereIn('subject_type', [
                class_basename($record),
                get_class($record),
            ])

            ->where(
                'subject_id',
                $record->getKey()
            )

            ->get();

        // Une seule trace doit correspondre
        // a cette suppression.

        if ($logs->count() !== 1) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_DELETION_AUDIT_FAILED'
            );
        }

        $audit = $logs->first();

        if (
            (string) $audit->user_id
                !== (string) $user->getKey()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_DELETION_AUDIT_USER_INVALID'
            );
        }

        if (
            (string) $audit->subject_id
                !== (string) $record->getKey()

            || $audit->action !== 'record.deleted'
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_DELETION_AUDIT_SUBJECT_INVALID'
            );
        }

        $metadata = $audit->metadata;

        if (!is_array($metadata)) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_DELETION_AUDIT_METADATA_INVALID'
            );
        }

        // Refuser les champs sensibles explicites
        // dans les metadonnees du journal.

        $this->assertSafeAuditMetadata($metadata);
    }

    private function assertSafeAuditMetadata(
        array $metadata
    ): void {

        foreach ($metadata as $key => $value) {

            $normalized = strtolower(
                str_replace(
                    ['-', '_', ' '],
                    '',
                    (string) $key
                )
            );

            if (in_array($normalized, [
                'password',
                'passwordconfirmation',
                'currentpassword',
                'newpassword',
                'deletionpassword',
                'bulkdeletionpassword',
                'confirmationpassword',
                'remembertoken',
                'twofactorsecret',
                'twofactorrecoverycodes',
            ], true)) {

                throw new RuntimeException(
                    'GESTPHAR_TRASH_SENSITIVE_AUDIT_METADATA'
                );
            }

            if (is_array($value)) {

                $this->assertSafeAuditMetadata(
                    $value
                );
            }
        }
    }

    // ============================================
    // SUPPRESSION D'UN ENREGISTREMENT
    // ============================================

    private function deleteRecord(
        User $user,
        Model $record
    ): void {

        // GESTPHAR_PHYSICAL_DELETE_D02

        TrashLockService::assertActiveDeadline();

        $this->assertConnection($record);

        app(TrashAuthorizationService::class)
            ->authorizeForceDeleteRecord(
                $user,
                $record
            );

        if (!$record->exists || !$record->trashed()) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_ACTIVE_RECORD_PROTECTED'
            );
        }

        $connection = $record->getConnection();

        if (!$connection->getPdo()->inTransaction()) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_TRANSACTION_REQUIRED'
            );
        }

        $table = $record->getTable();

        $keyName = $record->getKeyName();

        $id = $record->getRawOriginal($keyName);

        if (
            $id === null

            || $record->isDirty($keyName)

            || (string) $record->getKey() !== (string) $id
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_INVALID_PRIMARY_KEY'
            );
        }

        $lastAuditId = (int) (
            AuditLog::query()->max('id') ?? 0
        );

        $this->executeAuthorizedDeletion(
            $user,
            $record
        );

        // Verification physique sur la connexion
        // utilisee par la transaction.

        if (
            $connection->table($table)
                ->useWritePdo()
                ->where($keyName, $id)
                ->exists()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_PHYSICAL_DELETE_FAILED'
            );
        }

        if (
            $record->exists

            || $connection->transactionLevel() < 1

            || !$connection->getPdo()->inTransaction()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_DELETE_STATE_INVALID'
            );
        }

        $this->assertDeletionAudit(
            $user,
            $record,
            $lastAuditId
        );

        TrashLockService::assertActiveDeadline();
    }

    // ============================================
    // JOURNALISATION GROUPEE
    // ============================================

    private function writeBulkAudit(
        User $user,
        array $items
    ): void {

        $this->assertAuditAvailable();

        $connection = DB::connection();

        if (
            $connection->transactionLevel() < 1

            || !$connection->getPdo()->inTransaction()

            || (new AuditLog())->getConnection()
                !== $connection
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_AUDIT_TRANSACTION_REQUIRED'
            );
        }

        if (
            config('trash.audit.log_bulk_force_delete')
                !== true
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_BULK_AUDIT_REQUIRED'
            );
        }

        if (
            $items === []

            || count($items) > $this->maximumBulkItems()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_BULK_AUDIT_SELECTION_INVALID'
            );
        }

        $lastAuditId = (int) (
            AuditLog::query()
                ->useWritePdo()
                ->max('id') ?? 0
        );

        $metadata = [
            'deleted_count' => count($items),
            'items' => $items,
            'files_preserved' => true,
        ];

        $this->assertSafeAuditMetadata(
            $metadata
        );

        $audit = AuditLog::query()->forceCreate([
            'user_id' => $user->getKey(),

            'action' => 'trash.bulk_deleted',

            'subject_type' => 'Trash',

            'subject_id' => null,

            'description' =>
                'Suppression definitive groupee depuis la corbeille.',

            'metadata' => $metadata,

            'ip_address' => app()->runningInConsole()
                ? null
                : request()->ip(),
        ]);

        if (!$audit->exists || $audit->getKey() === null) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_BULK_AUDIT_FAILED'
            );
        }

        // Relire la trace depuis la base de donnees.

        $logs = AuditLog::query()
            ->useWritePdo()

            ->where('id', '>', $lastAuditId)

            ->where('action', 'trash.bulk_deleted')

            ->get();

        if ($logs->count() !== 1) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_BULK_AUDIT_COUNT_INVALID'
            );
        }

        $persisted = $logs->first();

        if (
            (string) $persisted->getKey()
                !== (string) $audit->getKey()

            || (string) $persisted->user_id
                !== (string) $user->getKey()

            || $persisted->subject_type !== 'Trash'

            || $persisted->subject_id !== null
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_BULK_AUDIT_IDENTITY_INVALID'
            );
        }

        $storedMetadata = $persisted->metadata;

        if (
            !is_array($storedMetadata)

            || ($storedMetadata['deleted_count'] ?? null)
                !== count($items)

            || ($storedMetadata['items'] ?? null)
                !== $items

            || ($storedMetadata['files_preserved'] ?? null)
                !== true
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_BULK_AUDIT_METADATA_INVALID'
            );
        }

        $this->assertSafeAuditMetadata(
            $storedMetadata
        );

        if (
            $connection->transactionLevel() < 1

            || !$connection->getPdo()->inTransaction()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_AUDIT_TRANSACTION_LOST'
            );
        }
    }

    // ============================================
    // SUPPRESSION DEFINITIVE INDIVIDUELLE
    // ============================================

    public function delete(
        string $resource,
        int $id,
        #[\SensitiveParameter]
        string $password,
        string $confirmation
    ): array {

        // Verification initiale des autorisations.

        $user = $this->authorizeDeletion();

        $this->modelClass($resource);

        // Confirmation administrative avant
        // acquisition du verrou de l'enregistrement.

        app(TrashAuthorizationService::class)
            ->verifyForceDeleteConfirmation(
                $user,
                $password,
                $confirmation,
                false
            );

        $authorizedUserId = $user->getKey();

        return app(TrashLockService::class)->withRecord(
            $resource,
            $id,
            function () use (
                $resource,
                $id,
                $authorizedUserId
            ): array {

                // Revalidation des autorisations
                // apres acquisition du verrou.

                $user = $this->authorizeDeletion();

                if (
                    (string) $user->getKey()
                        !== (string) $authorizedUserId
                ) {

                    throw new AuthorizationException(
                        'GESTPHAR_TRASH_AUTHENTICATED_USER_MISMATCH'
                    );
                }

                return DB::transaction(
                    function () use (
                        $user,
                        $resource,
                        $id
                    ): array {

                        $this->assertAuditAvailable();

                        // Recharger l'enregistrement
                        // dans la transaction.

                        $record = $this->findTrashed(
                            $resource,
                            $id
                        );

                        $this->assertConnection(
                            $record
                        );

                        app(TrashAuthorizationService::class)
                            ->authorizeForceDeleteRecord(
                                $user,
                                $record
                            );

                        // Suppression securisee et
                        // verification du journal.

                        $this->deleteRecord(
                            $user,
                            $record
                        );

                        TrashLockService::assertActiveDeadline();

                        return [
                            'success' => true,

                            'deleted_count' => 1,

                            'items' => [
                                [
                                    'resource' => $resource,
                                    'id' => $id,
                                ],
                            ],

                            'files_preserved' => true,

                            'deleted_files' => 0,
                        ];
                    }
                );
            }
        );
    }

    // ============================================
    // SUPPRESSION DEFINITIVE GROUPEE
    // ============================================

    public function deleteBulk(
        array $selection,
        #[\SensitiveParameter]
        string $password,
        string $confirmation
    ): array {

        // Autorisation administrative initiale.

        $user = $this->authorizeDeletion();

        app(TrashAuthorizationService::class)
            ->authorizeForceDelete(
                $user,
                true
            );

        if (
            config('trash.force_delete.bulk_enabled')
                !== true
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_BULK_DELETION_DISABLED'
            );
        }

        // Validation et normalisation de la selection.

        $items = $this->validateSelection(
            $selection
        );

        $authorizedUserId = $user->getKey();

        // Confirmation administrative.
        // Le mot de passe ne sera pas transmis
        // a la transaction SQL.

        app(TrashAuthorizationService::class)
            ->verifyForceDeleteConfirmation(
                $user,
                $password,
                $confirmation,
                true
            );

        // Acquisition de tous les verrous avant
        // ouverture de la transaction.

        return app(TrashLockService::class)->withRecords(
            $items,
            function () use (
                $items,
                $authorizedUserId
            ): array {

                // Revalidation administrative.

                $user = $this->authorizeDeletion();

                app(TrashAuthorizationService::class)
                    ->authorizeForceDelete(
                        $user,
                        true
                    );

                if (
                    (string) $user->getKey()
                        !== (string) $authorizedUserId
                ) {

                    throw new AuthorizationException(
                        'GESTPHAR_TRASH_AUTHENTICATED_USER_MISMATCH'
                    );
                }

                if (
                    config('trash.force_delete.bulk_enabled')
                        !== true
                ) {

                    throw new AuthorizationException(
                        'GESTPHAR_TRASH_BULK_DELETION_DISABLED'
                    );
                }

                return DB::transaction(
                    function () use (
                        $user,
                        $items
                    ): array {

                        $this->assertAuditAvailable();

                        // Verification du journal groupe
                        // avant la premiere suppression.

                        if (
                            config(
                                'trash.audit.log_bulk_force_delete'
                            ) !== true
                        ) {

                            throw new RuntimeException(
                                'GESTPHAR_TRASH_BULK_AUDIT_REQUIRED'
                            );
                        }

                        $records = [];

                        // Validation de tous les elements.

                        foreach ($items as $item) {

                            $record = $this->findTrashed(
                                $item['resource'],
                                $item['id']
                            );

                            $this->assertConnection(
                                $record
                            );

                            app(TrashAuthorizationService::class)
                                ->authorizeForceDeleteRecord(
                                    $user,
                                    $record
                                );

                            if (
                                !$record->exists
                                || !$record->trashed()
                            ) {

                                throw new RuntimeException(
                                    'GESTPHAR_TRASH_RECORD_NOT_TRASHED'
                                );
                            }

                            $records[] = $record;
                        }

                        // Suppression securisee.
                        // Chaque suppression doit etre
                        // journalisee individuellement.

                        foreach ($records as $record) {

                            $this->deleteRecord(
                                $user,
                                $record
                            );
                        }

                        // Journalisation groupee obligatoire.

                        $this->writeBulkAudit(
                            $user,
                            $items
                        );

                        // Conservation des fichiers R2.

                        TrashLockService::assertActiveDeadline();

                        return [
                            'success' => true,

                            'deleted_count' => count($items),

                            'items' => $items,

                            'files_preserved' => true,

                            'deleted_files' => 0,
                        ];
                    }
                );
            }
        );
    }


    // ============================================
    // AUTORISATION SQL PAR ENREGISTREMENT
    // ============================================

    public static function isSqlDeletionAuthorized(
        \Illuminate\Database\Connection $connection,
        mixed $table,
        mixed $id
    ): bool {

        // GESTPHAR_SQL_AUTHORIZATION_J02

        $record = self::$authorizedDeletionRecord;

        // Refus par defaut en dehors du contexte
        // interne de suppression definitive.

        if ($record === null) {
            return false;
        }

        // Configuration generale de securite.

        if (
            config('trash.enabled') !== true

            || config('trash.force_delete.enabled') !== true

            || config('trash.audit.enabled') !== true

            || config('trash.audit.log_force_delete') !== true
        ) {
            return false;
        }

        // Liste stricte des modeles et tables.

        $allowed = [
            \App\Models\Media::class => 'media',

            \App\Models\Review::class => 'reviews',

            \App\Models\Testimonial::class => 'testimonials',
        ];

        $class = get_class($record);

        if (!isset($allowed[$class])) {
            return false;
        }

        $resource = $allowed[$class];

        // Validation stricte de la table.

        if (
            !is_string($table)

            || $table !== $resource

            || $record->getTable() !== $resource
        ) {
            return false;
        }

        // Verification de la configuration
        // de la ressource concernee.

        if (
            config("trash.resources.{$resource}.enabled")
                !== true

            || config("trash.resources.{$resource}.model")
                !== $class
        ) {
            return false;
        }

        // Validation stricte de l'identifiant.

        if (!is_int($id) && !is_string($id)) {
            return false;
        }

        $normalizedId = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($normalizedId === false) {
            return false;
        }

        if ((string) $normalizedId !== (string) $id) {
            return false;
        }

        // Verification du contexte autorise.

        if (!self::isDeletionAuthorized($record)) {
            return false;
        }

        if (
            !$record->exists

            || !$record->trashed()

            || !$record->isForceDeleting()
        ) {
            return false;
        }

        // Verification de la connexion SQL.

        if (
            $connection->getDriverName() !== 'sqlite'

            || $record->getConnection() !== $connection

            || (new \App\Models\AuditLog())->getConnection()
                !== $connection
        ) {
            return false;
        }

        // Verification de la transaction.

        if (
            $connection->transactionLevel() < 1

            || !$connection->getPdo()->inTransaction()
        ) {
            return false;
        }

        // Protection de la cle primaire.

        $keyName = $record->getKeyName();

        if ($record->isDirty($keyName)) {
            return false;
        }

        $originalKey = $record->getRawOriginal(
            $keyName
        );

        if (
            $originalKey === null

            || $originalKey === ''
        ) {
            return false;
        }

        if (
            (string) $record->getKey()
                !== (string) $originalKey
        ) {
            return false;
        }

        // Autorisation limitee a cet enregistrement.

        return (string) $originalKey
            === (string) $normalizedId;
    }

}
