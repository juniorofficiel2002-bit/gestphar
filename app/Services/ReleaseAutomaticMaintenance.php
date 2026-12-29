<?php
namespace App\Services;

use App\Models\Release;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class ReleaseAutomaticMaintenance
{
    private static ?array $context = null;

    public static function authorized(Connection $db, mixed $id, mixed $operation): bool
    {
        return self::$context === [$db, (int) $id, $operation]
            && $db->transactionLevel() > 0 && $db->getPdo()->inTransaction();
    }

    public function run(): array
    {
        if (!app()->runningInConsole() || !app()->environment('production')
            || config('gestphar_release_automation.enabled') !== true
            || config('trash.enabled') !== true || config('trash.audit.enabled') !== true
            || config('trash.storage.keep_files_on_automatic_cleanup') !== true) {
            throw new RuntimeException('RELEASE_AUTO_DISABLED');
        }
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || $db->transactionLevel() !== 0) {
            throw new RuntimeException('RELEASE_AUTO_SQLITE_REQUIRED');
        }
        app(TrashSqlProtectionService::class)->register($db);
        $cutoff = now()->subDays(90)->format('Y-m-d H:i:s');
        $rotation = app(ReleaseRotationService::class);
        $moved = 0; $purged = 0;
        $ids = $rotation->preview()['eligible'];
        $expired = Release::onlyTrashed()->where('deletion_origin', 'admin')
            ->where('is_published', false)->where('deleted_at', '<=', $cutoff)
            ->orderBy('id')->limit(100)->pluck('id')->all();
        foreach (['move' => array_slice($ids, 0, 100), 'purge' => $expired] as $op => $items) {
            foreach ($items as $id) {
                $id = (int) $id;
                $changed = app(TrashLockService::class)->withRecord('releases', $id, function () use ($db, $id, $op, $cutoff, $rotation) {
                    return $db->transaction(function () use ($db, $id, $op, $cutoff, $rotation) {
                        TrashLockService::assertActiveDeadline();
                        $q = $db->table('releases')->where('id', $id)->where('is_published', false);
                        if ($op === 'move' && !in_array($id, $rotation->preview()['eligible'], true)) return 0;
                        if (self::$context !== null) throw new RuntimeException('RELEASE_AUTO_NESTED');
                        self::$context = [$db, $id, $op];
                        try {
                            $n = $op === 'move'
                                ? $q->whereNull('deleted_at')->whereNull('deletion_origin')->update(['deleted_at' => now(), 'deletion_origin' => 'admin', 'updated_at' => now()])
                                : $q->where('deletion_origin', 'admin')->whereNotNull('deleted_at')->where('deleted_at', '<=', $cutoff)->delete();
                            TrashLockService::assertActiveDeadline();
                            return $n;
                        } finally { self::$context = null; }
                    });
                });
                if ($changed === 1) {
                    Log::info('GESTPHAR_RELEASE_AUTO', ['id' => $id, 'operation' => $op, 'r2_preserved' => true]);
                    if ($op === 'move') $moved++; else $purged++;
                }
            }
        }
        return compact('moved', 'purged');
    }
}
