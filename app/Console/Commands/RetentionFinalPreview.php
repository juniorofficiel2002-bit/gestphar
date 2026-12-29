<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\ReleaseRotationService;
use App\Services\LicenseRetirementService;
class RetentionFinalPreview extends Command {
 protected $signature = 'gestphar:retention-final-preview';
 protected $description = 'Read-only retention inventory; no deletion';
 public function handle(): int {
  $db=DB::connection();
  if ($db->getDriverName() !== 'sqlite') return self::FAILURE;
  $pdo=$db->getPdo(); $pdo->exec('PRAGMA query_only=ON');
  try {
   if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok' || $pdo->query('PRAGMA foreign_key_check')->fetch()) return self::FAILURE;
   foreach ([ 'licenses'=>app(LicenseRetirementService::class)->preview(), 'releases'=>app(ReleaseRotationService::class)->preview()] as $type=>$data) {
    $this->info($type.' candidates: '.count($data['eligible']).'; protected: '.count($data['protected']));
   }
   foreach (['releases','media','reviews','testimonials'] as $table) {
    $this->info($table.' trash older than 90 days: '.DB::table($table)->whereNotNull('deleted_at')->where('deleted_at','<=',now()->subDays(90))->count());
   }
   $this->info('GB01_PREPARATION_READ_ONLY_OK'); return self::SUCCESS;
  } finally { $pdo->exec('PRAGMA query_only=OFF'); }
 }
}
