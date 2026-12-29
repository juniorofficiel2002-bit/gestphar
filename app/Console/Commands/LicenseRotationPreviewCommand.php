<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class LicenseRotationPreviewCommand extends Command {
 protected $signature = 'gestphar:licenses-rotation-preview';
 protected $description = 'Read-only preview of expired license rotation';
 public function handle(): int {
  if (DB::connection()->getDriverName() !== 'sqlite') return self::FAILURE;
  $count = DB::selectOne("SELECT COUNT(*) AS total FROM (SELECT ROW_NUMBER() OVER(PARTITION BY o.user_id ORDER BY julianday(l.expires_at) DESC,l.id DESC) AS rn FROM licenses l JOIN orders o ON o.id=l.order_id WHERE o.user_id IS NOT NULL AND julianday(l.expires_at)<=julianday(?)) WHERE rn>10", [now()->format('Y-m-d H:i:s')]);
  $this->info('Candidates: '. $count->total);
  $this->info('GESTPHAR_GB01_V22C_PREVIEW_OK');
  return self::SUCCESS;
 }
}
