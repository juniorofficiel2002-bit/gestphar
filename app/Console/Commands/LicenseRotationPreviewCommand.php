<?php

namespace App\Console\Commands;

use App\Services\LicenseRetirementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class LicenseRotationPreviewCommand extends Command
{
    protected $signature =
        'gestphar:licenses-rotation-preview';

    protected $description =
        'Read-only SQLite/MySQL expired license rotation preview';

    public function handle(
        LicenseRetirementService $service
    ): int {
        try {
            $driver = DB::connection()->getDriverName();

            if (!in_array($driver, ['sqlite', 'mysql'], true)) {
                $this->error('Unsupported database driver.');

                return self::FAILURE;
            }

            $result = $service->preview();

            $this->table(
                ['Control', 'Result'],
                [
                    ['Database driver', $driver],
                    ['Retention limit', LicenseRetirementService::RETENTION_LIMIT],
                    ['Total candidates', $result['total']],
                    ['Eligible licenses', count($result['eligible'])],
                    ['Protected licenses', count($result['protected'])],
                    ['Execution mode', 'READ ONLY'],
                ]
            );

            $this->info('GESTPHAR_GB01_V22C_PREVIEW_OK');
            $this->info('REST06_A_LICENSE_PREVIEW_OK');

            return self::SUCCESS;

        } catch (Throwable $exception) {

            report($exception);

            $this->error(
                'License preview failed: '
                . get_class($exception)
            );

            return self::FAILURE;
        }
    }
}