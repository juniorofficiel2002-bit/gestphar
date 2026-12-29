<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\LicenseRetirementService;
use Illuminate\Support\Facades\Log;
class AutomaticLicenseRetirement extends Command
{
    protected $signature = 'gestphar:license-retirement-auto';
    protected $description = 'Controlled automatic expired license retirement';
    public function handle(LicenseRetirementService $service): int
    {
        try {
            $result = $service->retireAutomatically();
            $this->info(json_encode($result, JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('gestphar.license_retirement_failed', ['type' => get_class($e)]);
            $this->error('Retirement failed or disabled; inspect application logs.');
            return self::FAILURE;
        }
    }
}
