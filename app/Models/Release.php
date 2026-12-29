<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Release extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes,
        \App\Models\Concerns\ProtectsPermanentDeletion {

        \App\Models\Concerns\ProtectsPermanentDeletion::forceDelete
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \App\Models\Concerns\ProtectsPermanentDeletion::forceDeleteQuietly
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \Illuminate\Database\Eloquent\SoftDeletes::forceDelete
            as private performProtectedForceDelete;

        \App\Models\Concerns\ProtectsPermanentDeletion::restore
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \App\Models\Concerns\ProtectsPermanentDeletion::restoreQuietly
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \Illuminate\Database\Eloquent\SoftDeletes::restore
            as private performProtectedRestore;
    }

    // GESTPHAR_RELEASE_INSTALLER_C06E

    protected static function booted(): void
    {
        static::updating(
            static function (self $record): void {

                if (!$record->isDirty('r2_file_path')) {
                    return;
                }

                $operation = 'installer_replacement';

                $preservation = app(
                    \App\Services\TrashFilePreservationService::class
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
                        'GESTPHAR_INSTALLER_PRESERVATION_REQUIRED'
                    );
                }
            }
        );
    }

    protected $fillable = [
        'version',
        'title',
        'changelog',
        'r2_file_path',
        'file_size_mb',
        'available_until',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'available_until' => 'datetime',
        'file_size_mb' => 'decimal:2',
    ];

    // ============================================
    // DISPONIBILITE DE LA VERSION
    // ============================================

    public function isAvailable(): bool
    {
        return !$this->trashed() && $this->is_published

            && filled($this->r2_file_path)

            && (
                $this->published_at === null
                || $this->published_at->lessThanOrEqualTo(now())
            )

            && (
                $this->available_until === null
                || $this->available_until->isFuture()
            );
    }

    // ============================================
    // VERSIONS DISPONIBLES
    // ============================================

    public function scopeAvailable(
        Builder $query
    ): Builder {

        return $query

            ->where('is_published', true)

            ->whereNotNull('r2_file_path')

            ->where('r2_file_path', '!=', '')

            ->where(function (Builder $query) {

                $query

                    ->whereNull('published_at')

                    ->orWhere(
                        'published_at',
                        '<=',
                        now()
                    );

            })

            ->where(function (Builder $query) {

                $query

                    ->whereNull('available_until')

                    ->orWhere(
                        'available_until',
                        '>',
                        now()
                    );

            });
    }

    // ============================================
    // NORMALISATION DU NUMERO DE VERSION
    // ============================================

    public static function normalizeVersion(
        ?string $version
    ): ?string {

        if ($version === null) {
            return null;
        }

        $version = trim($version);

        $version = preg_replace(
            '/^[vV]/',
            '',
            $version
        );

        if (
            !is_string($version)

            || strlen($version) > 50

            || !preg_match(
                '/^[0-9]+(?:\.[0-9]+){1,3}$/D',
                $version
            )
        ) {

            return null;
        }

        $parts = explode('.', $version);

        foreach ($parts as $part) {

            if (strlen($part) > 9) {
                return null;
            }
        }

        $parts = array_map(
            fn ($part) => (string) ((int) $part),
            $parts
        );

        while (count($parts) < 4) {

            $parts[] = '0';
        }

        return implode('.', $parts);
    }

    // ============================================
    // VALIDATION DU NUMERO DE VERSION
    // ============================================

    public static function validVersion(
        ?string $version
    ): bool {

        return static::normalizeVersion(
            $version
        ) !== null;
    }

    // ============================================
    // CHEMIN DE L'INSTALLATEUR
    // ============================================

    public function hasValidInstallerPath(): bool
    {
        $path = $this->r2_file_path;

        return is_string($path)

            && filled($path)

            && str_starts_with(
                $path,
                'releases/'
            )

            && !str_contains($path, '..')

            && !str_contains($path, '\\')

            && !preg_match(
                '/[\x00-\x1F\x7F]/',
                $path
            )

            && strtolower(
                pathinfo(
                    $path,
                    PATHINFO_EXTENSION
                )
            ) === 'exe';
    }

    // ============================================
    // DERNIERE VERSION DISPONIBLE
    // ============================================

    public static function latestAvailable(): ?self
    {
        $latest = null;

        $latestVersion = null;

        foreach (
            static::query()

                ->available()

                ->orderByDesc('published_at')

                ->orderByDesc('id')

                ->cursor()

            as $release
        ) {

            if (
                !$release->isAvailable()

                || !$release->hasValidInstallerPath()
            ) {

                continue;
            }

            $version = static::normalizeVersion(
                $release->version
            );

            if ($version === null) {

                continue;
            }

            if (
                $latest === null

                || version_compare(
                    $version,
                    $latestVersion,
                    '>'
                )
            ) {

                $latest = $release;

                $latestVersion = $version;
            }
        }

        return $latest;
    }

    // ============================================
    // COMPARAISON AVEC LA VERSION INSTALLEE
    // ============================================

    public function isNewerThan(
        ?string $installedVersion
    ): bool {

        $installed = static::normalizeVersion(
            $installedVersion
        );

        $available = static::normalizeVersion(
            $this->version
        );

        if (
            $installed === null

            || $available === null
        ) {

            return false;
        }

        return version_compare(
            $available,
            $installed,
            '>'
        );
    }

    // ============================================
    // DISPONIBILITE D'UNE MISE A JOUR
    // ============================================

    public static function updateAvailableFor(
        ?string $installedVersion
    ): bool {

        if (
            !static::validVersion(
                $installedVersion
            )
        ) {

            return false;
        }

        $latest = static::latestAvailable();

        return $latest !== null

            && $latest->isNewerThan(
                $installedVersion
            );
    }
}