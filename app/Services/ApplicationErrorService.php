<?php

namespace App\Services;

use App\Models\ApplicationError;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApplicationErrorService
{
    public const RESULT_RECORDED = 'recorded';

    public const RESULT_FILTERED = 'filtered';

    public const RESULT_FAILED = 'failed';

    private static bool $recording = false;

    private const LEVEL_PRIORITIES = [
        'debug' => 100,
        'info' => 200,
        'notice' => 250,
        'warning' => 300,
        'error' => 400,
        'critical' => 500,
        'alert' => 550,
        'emergency' => 600,
    ];

    public function __construct(
        private readonly SettingsService $settings
    ) {
    }

    // ============================================
    // CAPTURE DES EXCEPTIONS LARAVEL
    // ============================================

    public function captureException(
        Throwable $exception
    ): ?ApplicationError {

        try {

            $console = app()->runningInConsole();

            $file = str_replace(
                '\\',
                '/',
                $exception->getFile()
            );

            $basePath = str_replace(
                '\\',
                '/',
                base_path()
            );

            $file = Str::startsWith(
                $file,
                $basePath . '/'
            )
                ? Str::after($file, $basePath . '/')
                : basename($file);

            $httpStatus = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : 500;

            return $this->record([

                'source' => $this->detectSource(),

                'level' => $httpStatus >= 500
                    ? ApplicationError::LEVEL_ERROR
                    : ApplicationError::LEVEL_WARNING,

                'category' => 'exception',

                'title' => class_basename($exception),

                'exception_class' => get_class($exception),

                'file' => $file,

                'line' => $exception->getLine(),

                'route' => $console
                    ? null
                    : request()->route()?->getName(),

                'http_method' => $console
                    ? null
                    : request()->method(),

                'http_status' => $console
                    ? null
                    : $httpStatus,

                'environment' => app()->environment(),

                'user_id' => $console
                    ? null
                    : auth()->id(),

            ]);

        } catch (Throwable $exception) {

            $this->reportCollectorFailure($exception);

            return null;
        }
    }

    // ============================================
    // COMPATIBILITE AVEC LES SERVICES EXISTANTS
    // ============================================

    public function record(
        array $data
    ): ?ApplicationError {

        $result = $this->recordWithResult($data);

        return $result['error'];
    }

    // ============================================
    // COLLECTE AVEC RESULTAT DETAILLE
    // ============================================

    public function recordWithResult(
        array $data
    ): array {

        if (self::$recording) {

            return $this->result(
                self::RESULT_FAILED,
                'RECURSIVE_COLLECTION'
            );
        }

        self::$recording = true;

        try {

            if (!Schema::hasTable('application_errors')) {

                return $this->result(
                    self::RESULT_FAILED,
                    'ERROR_TABLE_UNAVAILABLE'
                );
            }

            if (!$this->settings->boolean(
                'error_logging_enabled',
                true
            )) {

                return $this->result(
                    self::RESULT_FILTERED,
                    'LOGGING_DISABLED'
                );
            }

            $source = $data['source']
                ?? ApplicationError::SOURCE_SYSTEM;

            $level = $data['level']
                ?? ApplicationError::LEVEL_ERROR;

            if (
                !is_string($source)
                || !array_key_exists(
                    $source,
                    ApplicationError::sources()
                )
            ) {

                return $this->result(
                    self::RESULT_FAILED,
                    'INVALID_SOURCE'
                );
            }

            if (
                !is_string($level)
                || !array_key_exists(
                    $level,
                    self::LEVEL_PRIORITIES
                )
            ) {

                return $this->result(
                    self::RESULT_FAILED,
                    'INVALID_LEVEL'
                );
            }

            if (!$this->isSourceEnabled($source)) {

                return $this->result(
                    self::RESULT_FILTERED,
                    'SOURCE_DISABLED'
                );
            }

            if (!$this->isLevelAllowed($level)) {

                return $this->result(
                    self::RESULT_FILTERED,
                    'BELOW_MINIMUM_LEVEL'
                );
            }

            $payload = $this->preparePayload(
                $data,
                $source,
                $level
            );

            $fingerprint = $this->fingerprint(
                $payload
            );

            $error = $this->persist(
                $payload,
                $fingerprint
            );

            return $this->result(
                self::RESULT_RECORDED,
                null,
                $error
            );

        } catch (Throwable $exception) {

            $this->reportCollectorFailure($exception);

            return $this->result(
                self::RESULT_FAILED,
                'COLLECTION_FAILED'
            );

        } finally {

            self::$recording = false;
        }
    }

    // ============================================
    // PREPARATION DES DONNEES
    // ============================================

    private function preparePayload(
        array $data,
        string $source,
        string $level
    ): array {

        return [

            'source' => $source,

            'level' => $level,

            'category' => $this->safeIdentifier(
                $data['category'] ?? null,
                100
            ),

            'error_code' => $this->safeIdentifier(
                $data['error_code'] ?? null,
                100
            ),

            'title' => $this->safeIdentifier(
                $data['title'] ?? null,
                255
            ) ?? 'ApplicationError',

            // Aucun message brut d'exception.

            'message' => null,

            'exception_class' => $this->safeIdentifier(
                $data['exception_class'] ?? null,
                255
            ),

            'file' => $this->safeIdentifier(
                $data['file'] ?? null,
                500
            ),

            'line' => $this->positiveInteger(
                $data['line'] ?? null
            ),

            'route' => $this->safeIdentifier(
                $data['route'] ?? null,
                255
            ),

            'http_method' => $this->safeIdentifier(
                $data['http_method'] ?? null,
                10
            ),

            'http_status' => $this->validHttpStatus(
                $data['http_status'] ?? null
            ),

            'environment' => $this->safeIdentifier(
                $data['environment']
                    ?? app()->environment(),
                50
            ),

            'application_version' => $this->safeIdentifier(
                $data['application_version']
                    ?? $this->settings->get('product_version'),
                50
            ),

            // Ces identifiants doivent provenir
            // d'un contexte authentifie cote serveur.

            'user_id' => $this->positiveInteger(
                $data['user_id'] ?? null
            ),

            'license_id' => $this->positiveInteger(
                $data['license_id'] ?? null
            ),

            'installation_reference' =>
                $this->safeInstallationReference(
                    $data['installation_reference'] ?? null
                ),

            'metadata' => $this->sanitizeMetadata(
                is_array($data['metadata'] ?? null)
                    ? $data['metadata']
                    : []
            ),

        ];
    }

    // ============================================
    // ENREGISTREMENT ET CONCURRENCE
    // ============================================

    private function persist(
        array $payload,
        string $fingerprint
    ): ApplicationError {

        try {

            return DB::transaction(
                function () use (
                    $payload,
                    $fingerprint
                ): ApplicationError {

                    $existing = ApplicationError::query()

                        ->where(
                            'fingerprint',
                            $fingerprint
                        )

                        ->lockForUpdate()

                        ->first();

                    if ($existing) {

                        return $this->updateOccurrence(
                            $existing,
                            $payload
                        );
                    }

                    return ApplicationError::query()
                        ->create([

                            ...$payload,

                            'reference' =>
                                (string) Str::uuid(),

                            'fingerprint' =>
                                $fingerprint,

                            'occurrences' => 1,

                            'first_seen_at' => now(),

                            'last_seen_at' => now(),

                            'status' =>
                                ApplicationError::STATUS_OPEN,

                        ]);

                },
                3
            );

        } catch (UniqueConstraintViolationException $exception) {

            // Une autre requete a cree le meme incident
            // pendant la tentative d'enregistrement.

            return DB::transaction(
                function () use (
                    $payload,
                    $fingerprint,
                    $exception
                ): ApplicationError {

                    $existing = ApplicationError::query()

                        ->where(
                            'fingerprint',
                            $fingerprint
                        )

                        ->lockForUpdate()

                        ->first();

                    if (!$existing) {
                        throw $exception;
                    }

                    return $this->updateOccurrence(
                        $existing,
                        $payload
                    );

                },
                3
            );
        }
    }

    // ============================================
    // ACTUALISATION DES OCCURRENCES
    // ============================================

    private function updateOccurrence(
        ApplicationError $error,
        array $payload
    ): ApplicationError {

        $error->occurrences =
            (int) $error->occurrences + 1;

        $error->last_seen_at = now();

        $error->metadata = $payload['metadata'];

        if (filled($payload['application_version'])) {

            $error->application_version =
                $payload['application_version'];
        }

        if (
            $error->isResolved()

            && $this->settings->boolean(
                'error_reopen_resolved',
                true
            )
        ) {

            $error->status =
                ApplicationError::STATUS_OPEN;

            $error->resolved_at = null;

            $error->resolved_by = null;

            $error->assigned_to = null;

            $error->resolution_notes = null;
        }

        $error->save();

        return $error;
    }

    // ============================================
    // DETECTION DE L'ORIGINE
    // ============================================

    private function detectSource(): string
    {
        if (app()->runningInConsole()) {

            return ApplicationError::SOURCE_SYSTEM;
        }

        $request = request();

        $routeName = $request->route()?->getName()
            ?? '';

        if (
            $request->is('admin', 'admin/*')

            || Str::startsWith(
                $routeName,
                'filament.admin.'
            )
        ) {

            return ApplicationError::SOURCE_ADMIN;
        }

        if ($request->is('api', 'api/*')) {

            return ApplicationError::SOURCE_API;
        }

        if (
            $request->is(
                'livewire/*',
                'livewire-*/*'
            )
        ) {

            if ($request->user()?->is_admin) {

                return ApplicationError::SOURCE_ADMIN;
            }

            $referer = $request->header('Referer');

            if (is_string($referer)) {

                $parts = parse_url($referer);

                if (
                    is_array($parts)

                    && isset($parts['host'])

                    && strcasecmp(
                        $parts['host'],
                        $request->getHost()
                    ) === 0
                ) {

                    $path = trim(
                        $parts['path'] ?? '',
                        '/'
                    );

                    if (
                        $path === 'admin'

                        || Str::startsWith(
                            $path,
                            'admin/'
                        )
                    ) {

                        return ApplicationError::SOURCE_ADMIN;
                    }
                }
            }
        }

        return ApplicationError::SOURCE_CLIENT;
    }

    // ============================================
    // PARAMETRES DE COLLECTE
    // ============================================

    private function isSourceEnabled(
        string $source
    ): bool {

        return $this->settings->boolean(

            'error_logging_' . $source . '_enabled',

            $source !== ApplicationError::SOURCE_DESKTOP
        );
    }

    private function isLevelAllowed(
        string $level
    ): bool {

        $minimum = $this->settings->get(

            'error_logging_minimum_level',

            ApplicationError::LEVEL_ERROR
        );

        if (!is_string($minimum)) {

            $minimum = ApplicationError::LEVEL_ERROR;
        }

        return (self::LEVEL_PRIORITIES[$level] ?? 0)

            >= (
                self::LEVEL_PRIORITIES[$minimum]
                ?? self::LEVEL_PRIORITIES['error']
            );
    }

    // ============================================
    // EMPREINTE UNIQUE DES INCIDENTS
    // ============================================

    private function fingerprint(
        array $data
    ): string {

        return hash(
            'sha256',

            json_encode([

                $data['source'] ?? null,

                $data['level'] ?? null,

                $data['category'] ?? null,

                $data['error_code'] ?? null,

                $data['title'] ?? null,

                $data['exception_class'] ?? null,

                $data['file'] ?? null,

                $data['line'] ?? null,

                $data['route'] ?? null,

                $data['http_status'] ?? null,

                $data['environment'] ?? null,

                $data['user_id'] ?? null,

                $data['license_id'] ?? null,

                $data['installation_reference'] ?? null,

            ], JSON_THROW_ON_ERROR)
        );
    }

    // ============================================
    // FILTRAGE DES IDENTIFIANTS
    // ============================================

    private function safeIdentifier(
        mixed $value,
        int $limit
    ): ?string {

        if (!is_string($value) || blank($value)) {

            return null;
        }

        $value = trim($value);

        if (!preg_match(
            '~^[a-zA-Z0-9_.:/+\\\\-]+$~D',
            $value
        )) {

            return null;
        }

        return Str::limit(
            $value,
            $limit,
            ''
        );
    }

    private function safeInstallationReference(
        mixed $value
    ): ?string {

        return is_string($value)
            && Str::isUuid($value)

                ? $value

                : null;
    }

    private function positiveInteger(
        mixed $value
    ): ?int {

        $integer = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        return $integer === false
            ? null
            : $integer;
    }

    private function validHttpStatus(
        mixed $value
    ): ?int {

        $status = $this->positiveInteger(
            $value
        );

        if (
            $status === null

            || $status < 100

            || $status > 599
        ) {

            return null;
        }

        return $status;
    }

    // ============================================
    // FILTRAGE DES METADONNEES
    // ============================================

    private function sanitizeMetadata(
        array $metadata
    ): array {

        $result = [];

        $booleanFields = [

            'database_available',

            'storage_available',

            'network_available',

            'backup_success',

            'sync_success',

        ];

        foreach ($booleanFields as $key) {

            if (
                array_key_exists($key, $metadata)

                && is_bool($metadata[$key])
            ) {

                $result[$key] = $metadata[$key];
            }
        }

        $numericFields = [

            'duration_ms' => 86400000,

            'retry_count' => 1000000,

            'memory_usage_mb' => 16777216,

        ];

        foreach (
            $numericFields
            as $key => $maximum
        ) {

            if (
                !isset($metadata[$key])

                || !is_numeric($metadata[$key])
            ) {

                continue;
            }

            $value = (float) $metadata[$key];

            if (
                is_finite($value)

                && $value >= 0

                && $value <= $maximum
            ) {

                $result[$key] = $value;
            }
        }

        return $result;
    }

    // ============================================
    // RESULTAT STANDARDISE
    // ============================================

    private function result(
        string $status,
        ?string $reason = null,
        ?ApplicationError $error = null
    ): array {

        return [

            'status' => $status,

            'reason' => $reason,

            'error' => $error,

        ];
    }

    // ============================================
    // PROTECTION CONTRE LES BOUCLES
    // ============================================

    private function reportCollectorFailure(
        Throwable $exception
    ): void {

        error_log(

            '[GESTPHAR] Error collector unavailable: '

            . get_class($exception)
        );
    }
}