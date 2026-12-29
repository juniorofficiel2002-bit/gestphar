<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Media;
use App\Models\Review;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TrashService
{
    // ============================================
    // CONSTRUCTEUR
    // ============================================

    public function __construct(

        private readonly TrashAuthorizationService $authorization

    ) {}

    // ============================================
    // TRADUCTIONS
    // ============================================

    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // LISTE STRICTE DES MODELES AUTORISES
    // ============================================

    private const ALLOWED_MODELS = [

        'reviews' => Review::class,

        'testimonials' => Testimonial::class,

        'media' => Media::class,
        'releases' => \App\Models\Release::class,

    ];

    // ============================================
    // UTILISATEUR ADMINISTRATIF ACTUEL
    // ============================================

    private function administrator(): User
    {
        $user = Auth::user();

        $this->authorization->authorizeAccess(

            $user instanceof User
                ? $user
                : null

        );

        return $user;
    }

    // ============================================
    // RESSOURCES DISPONIBLES
    // ============================================

    public function resources(): array
    {
        $this->administrator();

        return $this->authorizedResources();
    }

    private function authorizedResources(): array
    {
        $configured = config('trash.resources', []);

        $resources = [];

        foreach (self::ALLOWED_MODELS as $key => $class) {

            $resource = $configured[$key] ?? null;

            if (!is_array($resource)) {
                continue;
            }

            if (($resource['enabled'] ?? false) !== true) {
                continue;
            }

            if (($resource['model'] ?? null) !== $class) {
                continue;
            }

            if (!in_array(

                SoftDeletes::class,

                class_uses_recursive($class),

                true

            )) {
                continue;
            }

            $resources[$key] = $resource;
        }

        return $resources;
    }

    // ============================================
    // VALIDATION D'UNE RESSOURCE
    // ============================================

    private function resource(string $key): array
    {
        $resources = $this->authorizedResources();

        if (!isset($resources[$key])) {

            throw ValidationException::withMessages([

                'resource' => $this->tr(

                    'Cette ressource ne peut pas être gérée dans la corbeille.',

                    'This resource cannot be managed in trash.'

                ),

            ]);
        }

        return $resources[$key];
    }

    // ============================================
    // DUREE DE CONSERVATION
    // ============================================

    public function retentionDays(): int
    {
        $minimum = (int) config(
            'trash.retention.minimum_days',
            7
        );

        $maximum = max(

            $minimum,

            (int) config(
                'trash.retention.maximum_days',
                365
            )

        );

        return max(

            $minimum,

            min(

                $maximum,

                (int) config(
                    'trash.retention.days',
                    90
                )

            )

        );
    }

    // ============================================
    // DATE D'EXPIRATION
    // ============================================

    public function expirationDate(
        Model $record
    ): CarbonImmutable {

        return CarbonImmutable::parse(

            $record->deleted_at

        )->addDays(

            $this->retentionDays()

        );
    }

    // ============================================
    // JOURS RESTANTS
    // ============================================

    public function remainingDays(Model $record): int
    {
        $seconds = $this->expirationDate($record)
            ->getTimestamp()

            - now()->getTimestamp();

        return max(

            0,

            (int) ceil($seconds / 86400)

        );
    }

    // ============================================
    // COULEUR D'EXPIRATION
    // ============================================

    public function expirationColor(int $days): string
    {
        return match (true) {

            $days >= 31 => 'success',

            $days >= 15 => 'info',

            $days >= 7 => 'warning',

            $days >= 1 => 'orange',

            default => 'danger',

        };
    }

    // ============================================
    // LIBELLE D'UNE RESSOURCE
    // ============================================

    private function resourceLabel(
        array $resource,
        bool $singular = false
    ): string {

        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        $field = $singular
            ? 'singular_label'
            : 'label';

        return (string) (

            $resource[$field][$locale]

            ?? $resource[$field]['fr']

            ?? '—'

        );
    }

    // ============================================
    // TITRE D'UN ELEMENT
    // ============================================

    private function recordTitle(Model $record): string
    {
        return match (true) {

            $record instanceof Review =>

                $this->tr(
                    'Avis client',
                    'Customer review'
                )

                . ' #' . $record->getKey(),

            $record instanceof Testimonial =>

                (string) (

                    $record->client_name

                    ?: $this->tr(
                        'Témoignage',
                        'Testimonial'
                    )

                ),

            $record instanceof Media =>

                (string) (

                    $record->title

                    ?: $this->tr(
                        'Média',
                        'Media item'
                    )

                ),

            $record instanceof \App\Models\Release => (string) $record->version,
            default => '#' . $record->getKey(),

        };
    }

    // ============================================
    // DESCRIPTION
    // ============================================

    private function recordDescription(
        Model $record
    ): string {

        return match (true) {

            $record instanceof Review =>

                (string) ($record->comment ?? ''),

            $record instanceof Testimonial =>

                (string) ($record->content ?? ''),

            $record instanceof Media =>

                (string) ($record->description ?? ''),

            default => '',

        };
    }

    // ============================================
    // APERCU CLOUDFLARE R2
    // ============================================

    private function previewUrl(Model $record): ?string
    {
        $path = match (true) {

            $record instanceof Testimonial =>

                $record->photo_path,

            $record instanceof Media =>

                $record->file_path,

            default => null,

        };

        if (!is_string($path) || trim($path) === '') {

            return null;
        }

        if (
            str_contains($path, '..')

            || str_contains($path, '://')

            || str_contains($path, '\\')

            || str_starts_with($path, '/')
        ) {

            return null;
        }

        $url = Storage::disk('public')->url($path);

        return str_starts_with($url, 'https://')
            ? $url
            : null;
    }

    // ============================================
    // CONVERSION POUR L'INTERFACE
    // ============================================

    private function transform(
        string $key,
        Model $record
    ): array {

        $resource = $this->resource($key);

        $remaining = $this->remainingDays($record);

        return [

            'key' => $key . ':' . $record->getKey(),

            'resource' => $key,

            'id' => $record->getKey(),

            'module' => $this->resourceLabel($resource),

            'singular_module' => $this->resourceLabel(
                $resource,
                true
            ),

            'title' => $this->recordTitle($record),

            'description' => $this->recordDescription($record),

            'icon' => $resource['icon'] ?? 'heroicon-o-trash',

            'color' => $resource['color'] ?? 'gray',

            'preview_url' => $this->previewUrl($record),

            'media_type' => $record instanceof Media
                ? $record->type
                : null,

            'rating' => $record instanceof Review
                ? $record->rating
                : null,

            'deleted_at' => CarbonImmutable::parse(
                $record->deleted_at
            )->toIso8601String(),

            'expires_at' => $this->expirationDate(
                $record
            )->toIso8601String(),

            'remaining_days' => $remaining,

            'expiration_color' => $this->expirationColor(
                $remaining
            ),

            'expired' => $this->expirationDate(
                $record
            )->getTimestamp() <= now()->getTimestamp(),

        ];
    }

    // ============================================
    // STATISTIQUES
    // ============================================

    public function statistics(): array
    {
        $this->administrator();

        $resources = $this->authorizedResources();

        $days = $this->retentionDays();

        $warningDays = max(

            1,

            (int) config(
                'trash.retention.warning_days',
                7
            )

        );

        $now = CarbonImmutable::now();

        $expiredBefore = $now->subDays($days);

        $warningBefore = $now

            ->addDays($warningDays)

            ->subDays($days);

        $total = 0;

        $expired = 0;

        $expiringSoon = 0;

        $modules = [];

        foreach ($resources as $key => $resource) {

            $class = $resource['model'];

            $count = $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')->count();

            $expiredCount = $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')

                ->where(
                    'deleted_at',
                    '<=',
                    $expiredBefore
                )

                ->count();

            $warningCount = $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')

                ->where(
                    'deleted_at',
                    '>',
                    $expiredBefore
                )

                ->where(
                    'deleted_at',
                    '<=',
                    $warningBefore
                )

                ->count();

            $modules[$key] = [

                'label' => $this->resourceLabel($resource),

                'total' => $count,

                'expired' => $expiredCount,

                'expiring_soon' => $warningCount,

                'icon' => $resource['icon'] ?? 'heroicon-o-trash',

                'color' => $resource['color'] ?? 'gray',

            ];

            $total += $count;

            $expired += $expiredCount;

            $expiringSoon += $warningCount;
        }

        return [

            'total' => $total,

            'expired' => $expired,

            'expiring_soon' => $expiringSoon,

            'retention_days' => $days,

            'automatic_cleanup' => (bool) config(
                'trash.retention.automatic_cleanup',
                false
            ),

            'modules' => $modules,

        ];
    }

    // ============================================
    // RECHERCHE DES ELEMENTS SUPPRIMES
    // ============================================

    public function items(

        ?string $search = null,

        ?string $module = null,

        string $expiration = 'all'

    ): Collection {

        $this->administrator();

        $resources = $this->authorizedResources();

        if ($module !== null && $module !== 'all') {

            $resources = [

                $module => $this->resource($module),

            ];
        }

        $search = mb_strtolower(
            trim($search ?? '')
        );

        $items = collect();

        foreach ($resources as $key => $resource) {

            $class = $resource['model'];

            foreach (

                $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')

                    ->orderByDesc('deleted_at')

                    ->orderByDesc('id')

                    ->cursor()

                as $record

            ) {

                $item = $this->transform(
                    $key,
                    $record
                );

                if ($search !== '') {

                    $haystack = mb_strtolower(

                        implode(' ', [

                            $item['title'],

                            $item['description'],

                            $item['module'],

                            (string) $item['id'],

                        ])

                    );

                    if (!str_contains(
                        $haystack,
                        $search
                    )) {

                        continue;
                    }
                }

                $matchesExpiration = match ($expiration) {

                    'expired' => $item['expired'],

                    'expiring_soon' =>

                        !$item['expired']

                        && $item['remaining_days']

                            <= (int) config(
                                'trash.retention.warning_days',
                                7
                            ),

                    'active' => !$item['expired'],

                    default => true,

                };

                if ($matchesExpiration) {

                    $items->push($item);
                }
            }
        }

        return $items

            ->sortByDesc(

                fn (array $item): int =>

                    CarbonImmutable::parse(
                        $item['deleted_at']
                    )->getTimestamp()

            )

            ->values();
    }

    // ============================================
    // PAGINATION
    // ============================================

    public function paginate(

        ?string $search = null,

        ?string $module = null,

        string $expiration = 'all',

        int $page = 1,

        int $perPage = 12

    ): LengthAwarePaginator {

        $allowed = config(

            'trash.interface.pagination_options',

            [12, 24, 48]

        );

        if (!in_array(
            $perPage,
            $allowed,
            true
        )) {

            $perPage = 12;
        }

        $page = max(1, $page);

        $items = $this->items(

            $search,

            $module,

            $expiration

        );

        return new LengthAwarePaginator(

            $items->forPage(
                $page,
                $perPage
            )->values(),

            $items->count(),

            $perPage,

            $page

        );
    }

    // ============================================
    // CONSULTATION D'UN ELEMENT
    // ============================================

    public function find(
        string $resource,
        int $id
    ): array {

        $this->administrator();

        $configuration = $this->resource($resource);

        $class = $configuration['model'];

        $record = $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')

            ->whereKey($id)

            ->firstOrFail();

        return $this->transform(

            $resource,

            $record

        );
    }

    // ============================================
    // RESTAURATION INDIVIDUELLE
    // ============================================

    
    private function assertRestorationPreservation(
        \Illuminate\Database\Eloquent\Model $record,
        string $operation
    ): void {

        // GESTPHAR_RESTORE_PRESERVATION_L09D

        if (!in_array(
            $operation,
            ['restore', 'bulk_restore'],
            true
        )) {
            throw new \RuntimeException(
                'GESTPHAR_RESTORE_OPERATION_INVALID'
            );
        }

        if (
            !in_array(
                get_class($record),
                self::ALLOWED_MODELS,
                true
            )
            || !$record->exists
            || !$record->trashed()
        ) {
            throw new \RuntimeException(
                'GESTPHAR_RESTORE_RECORD_INVALID'
            );
        }

        if ($record->getRawOriginal('deletion_origin') !== 'admin') {

            throw new \Illuminate\Auth\Access\AuthorizationException(
                'GESTPHAR_ADMIN_DELETION_ORIGIN_REQUIRED'
            );
        }

        $preservation = app(
            TrashFilePreservationService::class
        );

        $preservation->assertPreservation(
            $operation
        );

        $inspection = $preservation->inspectRecord(
            $record,
            $operation
        );

        if (
            ($inspection['preserve_files'] ?? false)
                !== true
            || ($inspection['physical_deletion_authorized'] ?? true)
                !== false
        ) {
            throw new \RuntimeException(
                'GESTPHAR_RESTORE_FILE_PRESERVATION_REQUIRED'
            );
        }
    }

    
    // GESTPHAR_RESTORE_CONTEXT_L09D

    private static ?\Illuminate\Database\Eloquent\Model
        $authorizedRestorationRecord = null;

    public static function isRestorationAuthorized(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {
        return self::$authorizedRestorationRecord === $record
            && $record->getConnection()->transactionLevel() > 0;
    }

    
    // GESTPHAR_SQL_RESTORE_AUTHORIZATION_L09D

    public static function isSqlRestorationAuthorized(
        \Illuminate\Database\Connection $connection,
        mixed $table,
        mixed $id
    ): bool {

        $record = self::$authorizedRestorationRecord;

        if ($record === null) {
            return false;
        }

        if (
            config('trash.enabled') !== true
            || config('trash.audit.enabled') !== true
            || config('trash.audit.log_restore') !== true
        ) {
            return false;
        }

        $allowed = [
            \App\Models\Media::class => 'media',
            \App\Models\Release::class => 'releases',
            \App\Models\Review::class => 'reviews',
            \App\Models\Testimonial::class => 'testimonials',
        ];

        $class = get_class($record);

        if (
            !isset($allowed[$class])
            || !is_string($table)
            || $allowed[$class] !== $table
            || $record->getTable() !== $table
        ) {
            return false;
        }

        if (
            config("trash.resources.{$table}.enabled") !== true
            || config("trash.resources.{$table}.model") !== $class
        ) {
            return false;
        }

        if (
            !self::isRestorationAuthorized($record)
            || !$record->exists
            || $connection->getDriverName() !== 'sqlite'
            || $record->getConnection() !== $connection
            || $connection->transactionLevel() < 1
            || !$connection->getPdo()->inTransaction()
        ) {
            return false;
        }

        if (
            $record->getRawOriginal('deleted_at') === null
            || $record->getRawOriginal('deletion_origin') !== 'admin'
            || $record->getAttribute('deleted_at') !== null
            || $record->getAttribute('deletion_origin') !== null
        ) {
            return false;
        }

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

        if (
            $normalizedId === false
            || (string) $normalizedId !== (string) $id
        ) {
            return false;
        }

        $key = $record->getKeyName();

        if ($record->isDirty($key)) {
            return false;
        }

        $originalId = $record->getRawOriginal($key);

        return $originalId !== null
            && (string) $record->getKey() === (string) $originalId
            && (string) $originalId === (string) $normalizedId;
    }

    private function restoreAuthorizedRecord(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        if (
            self::$authorizedRestorationRecord !== null
            || !$record->exists
            || !$record->trashed()
            || $record->getConnection()->transactionLevel() < 1
            || $record->getRawOriginal('deletion_origin') !== 'admin'
        ) {
            throw new \Illuminate\Auth\Access\AuthorizationException(
                'GESTPHAR_RESTORE_CONTEXT_DENIED'
            );
        }

        self::$authorizedRestorationRecord = $record;

        try {
            return $record->restore() === true;
        } finally {
            self::$authorizedRestorationRecord = null;
        }
    }

    public function restore(
        string $resource,
        int $id
    ): bool {

        // GESTPHAR_STRICT_INDIVIDUAL_RESTORE_J03

        $user = $this->administrator();

        $this->authorization->authorizeRestore($user);

        $this->resource($resource);

        $authorizedUserId = $user->getKey();

        return app(TrashLockService::class)->withRecord(
            $resource,
            $id,
            function () use (
                $resource,
                $id,
                $authorizedUserId
            ): bool {

                // Revalidation administrative.

                $user = $this->administrator();

                $this->authorization->authorizeRestore(
                    $user
                );

                if (
                    (string) $user->getKey()
                        !== (string) $authorizedUserId
                ) {

                    throw new \Illuminate\Auth\Access\AuthorizationException(
                        'GESTPHAR_TRASH_AUTHENTICATED_USER_MISMATCH'
                    );
                }

                $configuration = $this->resource(
                    $resource
                );

                $class = $configuration['model'];

                return DB::transaction(
                    function () use (
                        $class,
                        $id,
                        $user
                    ): bool {

                        $connection = DB::connection();

                        // Journalisation obligatoire.

                        if (
                            config('trash.audit.enabled') !== true

                            || config('trash.audit.log_restore')
                                !== true
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_AUDIT_REQUIRED'
                            );
                        }

                        // Verification de la transaction.

                        if (
                            $connection->transactionLevel() < 1

                            || (new AuditLog())->getConnection()
                                !== $connection

                            || (new $class())->getConnection()
                                !== $connection
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_TRANSACTION_MISMATCH'
                            );
                        }

                        // Verification du journal.

                        if (
                            !$connection->getSchemaBuilder()
                                ->hasTable('audit_logs')
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_AUDIT_UNAVAILABLE'
                            );
                        }

                        // Recharger l'enregistrement.

                        $record = $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')
                            ->whereKey($id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (
                            !$record->exists

                            || !$record->trashed()

                            || $record->getConnection()
                                !== $connection
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RECORD_NOT_TRASHED'
                            );
                        }

                        // Dernier identifiant du journal
                        // avant la restauration.

                        $this->assertRestorationPreservation(
                            $record,
                            'restore'
                        );

                        TrashLockService::assertActiveDeadline();

                        $lastAuditId = (int) (
                            AuditLog::query()->max('id') ?? 0
                        );

                        // Restauration de l'enregistrement.

                        TrashLockService::assertActiveDeadline();

                        // GESTPHAR_ADMIN_ORIGIN_RESET_L09D

                        $record->setAttribute(
                            'deletion_origin',
                            null
                        );

                        if (!$this->restoreAuthorizedRecord($record)) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_FAILED'
                            );
                        }

                        // Verification de l'etat restaure.

                        $restored = $class::withTrashed()
                            ->whereKey($id)
                            ->firstOrFail();

                        if ($restored->trashed()) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_STATE_INVALID'
                            );
                        }

                        // Rechercher les nouvelles traces
                        // correspondant a cette restauration.

                        $logs = AuditLog::query()
                            ->where('id', '>', $lastAuditId)
                            ->where(
                                'action',
                                'record.restored'
                            )
                            ->where(
                                'subject_id',
                                $id
                            )
                            ->whereIn(
                                'subject_type',
                                [
                                    class_basename($class),
                                    $class,
                                ]
                            )
                            ->get();

                        // Une seule trace doit exister.

                        if ($logs->count() !== 1) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_AUDIT_COUNT_INVALID'
                            );
                        }

                        $audit = $logs->first();

                        // Verification de l'administrateur.

                        if (
                            (string) $audit->user_id
                                !== (string) $user->getKey()
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_AUDIT_USER_INVALID'
                            );
                        }

                        // Verification des metadonnees.

                        $metadata = $audit->metadata;

                        if (
                            !is_array($metadata)

                            || ($metadata['restored'] ?? false)
                                !== true
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_AUDIT_METADATA_INVALID'
                            );
                        }

                        TrashLockService::assertActiveDeadline();

                        return true;
                    },
                    3
                );
            }
        );
    }

    // ============================================
    // VALIDATION DE LA SELECTION GROUPEE
    // ============================================

    private function validateSelection(
        array $selection
    ): array {

        $maximum = max(

            1,

            (int) config(
                'trash.restore.maximum_bulk_items',
                100
            )

        );

        if (
            count($selection) === 0

            || count($selection) > $maximum
        ) {

            throw ValidationException::withMessages([

                'selection' => $this->tr(

                    "Sélection invalide. Maximum : {$maximum} éléments.",

                    "Invalid selection. Maximum: {$maximum} items."

                ),

            ]);
        }

        $validated = [];

        foreach ($selection as $value) {

            if (

                !is_string($value)

                || !preg_match(

                    '/^(reviews|testimonials|media|releases):([1-9][0-9]*)$/D',

                    $value,

                    $matches

                )

            ) {

                throw ValidationException::withMessages([

                    'selection' => $this->tr(

                        'Un élément sélectionné est invalide.',

                        'A selected item is invalid.'

                    ),

                ]);
            }

            $resource = $matches[1];

            $id = filter_var(

                $matches[2],

                FILTER_VALIDATE_INT,

                ['options' => ['min_range' => 1]]

            );

            if ($id === false) {

                throw ValidationException::withMessages([

                    'selection' => $this->tr(

                        'Identifiant invalide.',

                        'Invalid identifier.'

                    ),

                ]);
            }

            $this->resource($resource);

            $validated[$resource . ':' . $id] = [

                'resource' => $resource,

                'id' => $id,

            ];
        }

        ksort($validated);

        return array_values($validated);
    }

    // ============================================
    // RESTAURATION GROUPEE
    // ============================================

    public function restoreBulk(array $selection): array
    {
        // Autorisation initiale.

        $user = $this->administrator();

        $this->authorization->authorizeRestore(
            $user,
            true
        );

        // Validation et normalisation de la selection.

        $items = $this->validateSelection(
            $selection
        );

        $authorizedUserId = $user->getKey();

        // Acquisition de tous les verrous avant
        // ouverture de la transaction SQL.

        return app(TrashLockService::class)->withRecords(
            $items,
            function () use (
                $items,
                $authorizedUserId
            ): array {

                // Revalidation des permissions.

                $user = $this->administrator();

                $this->authorization->authorizeRestore(
                    $user,
                    true
                );

                if (
                    (string) $user->getKey()
                        !== (string) $authorizedUserId
                ) {

                    throw new \Illuminate\Auth\Access\AuthorizationException(
                        'GESTPHAR_TRASH_AUTHENTICATED_USER_MISMATCH'
                    );
                }

                return DB::transaction(
                    function () use (
                        $items,
                        $user
                    ): array {

                        $connection = DB::connection();

                        // Verification de la connexion
                        // utilisee par le journal.

                        if (
                            (new AuditLog())->getConnection()
                                !== $connection

                            || $connection->transactionLevel() < 1
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_TRANSACTION_MISMATCH'
                            );
                        }

                        // Journalisation obligatoire.

                        if (
                            config('trash.audit.enabled') !== true

                            || config('trash.audit.log_restore') !== true

                            || config('trash.audit.log_bulk_restore') !== true
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_RESTORE_AUDIT_REQUIRED'
                            );
                        }

                        if (
                            !$connection->getSchemaBuilder()
                                ->hasTable('audit_logs')
                        ) {

                            throw new \RuntimeException(
                                'GESTPHAR_TRASH_AUDIT_UNAVAILABLE'
                            );
                        }

                        $records = [];

                        // Validation de tous les elements
                        // avant la premiere restauration.

                        foreach ($items as $item) {

                            $configuration = $this->resource(
                                $item['resource']
                            );

                            $class = $configuration['model'];

                            $record = $class::onlyTrashed()
                    ->where('deletion_origin', 'admin')
                                ->whereKey($item['id'])
                                ->lockForUpdate()
                                ->firstOrFail();

                            if (
                                $record->getConnection()
                                    !== $connection
                            ) {

                                throw new \RuntimeException(
                                    'GESTPHAR_TRASH_TRANSACTION_MISMATCH'
                                );
                            }

                            if (
                                !$record->exists
                                || !$record->trashed()
                            ) {

                                throw new \RuntimeException(
                                    'GESTPHAR_TRASH_RECORD_NOT_TRASHED'
                                );
                            }

                            $this->assertRestorationPreservation(
                                $record,
                                'bulk_restore'
                            );

                            $records[] = [
                                'record' => $record,
                                'resource' => $item['resource'],
                                'id' => $item['id'],
                            ];
                        }

                        // Restauration des enregistrements.

                        $restored = [];

                        foreach ($records as $entry) {

                            $record = $entry['record'];

                            TrashLockService::assertActiveDeadline();

                            // GESTPHAR_ADMIN_ORIGIN_RESET_L09D

                        $record->setAttribute(
                            'deletion_origin',
                            null
                        );

                        if (!$this->restoreAuthorizedRecord($record)) {

                                throw new \RuntimeException(
                                    'GESTPHAR_BULK_RESTORE_FAILED'
                                );
                            }

                            $restored[] = [
                                'resource' => $entry['resource'],
                                'id' => $entry['id'],
                            ];
                        }

                        // Journalisation de l'operation groupee.

                        $this->writeBulkRestoreAudit(
                            $user,
                            $restored
                        );

                        TrashLockService::assertActiveDeadline();

                        return [
                            'success' => true,

                            'restored_count' => count($restored),

                            'items' => $restored,
                        ];
                    },
                    3
                );
            }
        );
    }

    // ============================================
    // JOURNALISATION GROUPEE
    // ============================================

    private function writeBulkRestoreAudit(

        User $user,

        array $items

    ): void {

        if (

            !config('trash.audit.enabled', true)

            || !config(
                'trash.audit.log_bulk_restore',
                true
            )

        ) {

            return;
        }

        AuditLog::query()->forceCreate([

            'user_id' => $user->getKey(),

            'action' => 'trash.bulk_restored',

            'subject_type' => 'Trash',

            'subject_id' => null,

            'description' =>

                'Restauration groupée depuis la corbeille générale.',

            'metadata' => [

                'restored_count' => count($items),

                'items' => $items,

            ],

            'ip_address' => app()->runningInConsole()

                ? null

                : request()->ip(),

        ]);
    }
}