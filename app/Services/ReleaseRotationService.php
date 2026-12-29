<?php

namespace App\Services;

use App\Models\Release;
use RuntimeException;

class ReleaseRotationService
{
    public const RETENTION_LIMIT = 5;

    public function preview(): array
    {
        $releases = Release::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $valid = [];
        $protected = [];
        $eligible = [];
        $retained = [];

        foreach ($releases as $release) {

            $version = Release::normalizeVersion(
                $release->version
            );

            if (
                $version === null
                || !$release->hasValidInstallerPath()
            ) {
                $protected[] = [
                    'id' => $release->id,
                    'reason' => 'invalid_version_or_path',
                ];

                continue;
            }

            $valid[] = [
                'release' => $release,
                'version' => $version,
            ];
        }

        usort($valid, function ($a, $b) {

            $comparison = version_compare(
                $b['version'],
                $a['version']
            );

            return $comparison !== 0
                ? $comparison
                : $b['release']->id <=> $a['release']->id;
        });

        $latest = Release::latestAvailable();

        foreach ($valid as $position => $item) {

            $release = $item['release'];

            if ($position < self::RETENTION_LIMIT) {
                $retained[] = $release->id;
                continue;
            }

            if (
                $latest !== null
                && $latest->id === $release->id
            ) {
                $protected[] = [
                    'id' => $release->id,
                    'reason' => 'latest_available',
                ];

                continue;
            }

            if ($release->isAvailable()) {
                $protected[] = [
                    'id' => $release->id,
                    'reason' => 'available_for_download',
                ];

                continue;
            }

            if (
                $release->is_published
                && $release->published_at !== null
                && $release->published_at->isFuture()
            ) {
                $protected[] = [
                    'id' => $release->id,
                    'reason' => 'scheduled_publication',
                ];

                continue;
            }

            // Published releases must first be unpublished by an administrator.
            if ($release->is_published) {
                $protected[] = [
                    'id' => $release->id,
                    'reason' => 'published_release',
                ];
                continue;
            }

            $eligible[] = $release->id;
        }

        return [
            'total' => $releases->count(),
            'retention_limit' => self::RETENTION_LIMIT,
            'retained' => $retained,
            'protected' => $protected,
            'eligible' => $eligible,
            'execution_enabled' => false,
        ];
    }

    public function rotate(): array
    {
        if (config('trash.release_rotation_enabled', false) !== true) {
            throw new RuntimeException('RELEASE_ROTATION_EXECUTION_DISABLED');
        }

        $user = \Filament\Facades\Filament::auth()->user();
        if (!$user instanceof \App\Models\User || !(bool) $user->is_admin) {
            throw new \Illuminate\Auth\Access\AuthorizationException('RELEASE_ROTATION_ADMIN_REQUIRED');
        }

        $moved = [];
        foreach ($this->preview()['eligible'] as $id) {
            $release = Release::query()->findOrFail($id);
            \App\Filament\Support\TrashAction::moveToTrash(
                $release,
                fn (Release $fresh): bool => in_array($fresh->id, $this->preview()['eligible'], true)
            );
            $moved[] = $id;
        }
        return ['moved' => $moved];
    }
}