<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\ReleaseAutomaticMaintenance;
use Illuminate\Support\Facades\Log;
class AutomaticReleaseMaintenance extends Command {
 protected $signature = 'gestphar:release-auto';
 protected $description = 'Rotate and purge release records only; preserve R2';
 public function handle(): int {
  try { $this->info(json_encode(app(ReleaseAutomaticMaintenance::class)->run(), JSON_THROW_ON_ERROR)); return self::SUCCESS; }
  catch (\Throwable $e) { Log::error('GESTPHAR_RELEASE_AUTO_FAILED', ['type'=>get_class($e)]); $this->error('Release maintenance failed; see logs'); return self::FAILURE; }
 }
}
