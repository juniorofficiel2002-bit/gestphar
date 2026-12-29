<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ClientInstallation;
use App\Models\License;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientAuthenticationService
{
    public function __construct(
        private readonly SettingsService $settings
    ) {
    }

    // ============================================
    // CONFIGURATION
    // ============================================

    public function isEnabled(): bool
    {
        return $this->settings->boolean(
            'desktop_monitoring_enabled',
            false
        );
    }

    public function tokenLifetimeDays(): int
    {
        return max(
            1,
            min(
                365,
                $this->settings->integer(
                    'desktop_token_lifetime_days',
                    30
                )
            )
        );
    }

    // ============================================
    // ENREGISTREMENT ADMINISTRATIF
    // ============================================

    public function register(
        License $license
    ): array {

        $this->authorizeAdministrator();

        abort_unless($this->isEnabled(), 503);

        return DB::transaction(function () use ($license) {

            $license = $this->lockLicense($license);

            $this->validateLicense($license);

            $machineHash = hash(
                'sha256',
                (string) $license->machine_id
            );

            $installation = ClientInstallation::query()
                ->where('license_id', $license->id)
                ->where('machine_hash', $machineHash)
                ->lockForUpdate()
                ->first();

            if ($installation) {
                throw ValidationException::withMessages([
                    'installation' =>
                        'Cette installation est déjà enregistrée.',
                ]);
            }

            $token = $this->generateToken();

            $installation = new ClientInstallation();

            $installation->forceFill([

                'reference' => (string) Str::uuid(),

                'license_id' => $license->id,

                'machine_hash' => $machineHash,

                'token_hash' => $this->hashToken($token),

                'token_issued_at' => now(),

                'token_expires_at' => now()->addDays(
                    $this->tokenLifetimeDays()
                ),

                'token_revoked_at' => null,

                'health_status' =>
                    ClientInstallation::STATUS_UNKNOWN,

                'registered_at' => now(),

                'is_enabled' => true,

                'monitoring_consent_at' => null,

                'monitoring_consent_revoked_at' => null,

            ])->save();

            $this->writeAudit(
                $installation,
                'installation.registered',
                'Installation cliente enregistrée.'
            );

            return $this->tokenResponse(
                $installation,
                $token
            );

        }, 3);
    }

    // ============================================
    // AUTHENTIFICATION
    // ============================================

    public function authenticate(
        string $reference,
        string $token
    ): ?ClientInstallation {

        $installation = $this->findByCredentials(
            $reference,
            $token
        );

        if (!$installation) {
            return null;
        }

        if (!$installation->canAuthenticate()) {
            return null;
        }

        return $installation;
    }

    private function findByCredentials(
        string $reference,
        string $token
    ): ?ClientInstallation {

        if (!$this->isEnabled()) {
            return null;
        }

        if (
            !Str::isUuid($reference)
            || !preg_match('/^[a-f0-9]{64}$/D', $token)
        ) {
            return null;
        }

        $installation = ClientInstallation::query()
            ->with('license.order')
            ->where('reference', $reference)
            ->first();

        if (!$installation) {
            return null;
        }

        if (!$installation->matchesToken($token)) {
            return null;
        }

        if (
            !$installation->isEnabled()
            || !$installation->hasValidLicense()
        ) {
            return null;
        }

        return $installation;
    }

    // ============================================
    // CONSENTEMENT DU CLIENT
    // ============================================

    public function grantConsent(
        string $reference,
        string $token
    ): void {

        DB::transaction(function () use (
            $reference,
            $token
        ): void {

            $installation = $this->findByCredentials(
                $reference,
                $token
            );

            abort_unless($installation, 401);

            $installation = ClientInstallation::query()
                ->lockForUpdate()
                ->findOrFail($installation->id);

            abort_unless(
                $installation->matchesToken($token)
                && $installation->isEnabled()
                && $installation->hasValidLicense(),
                401
            );

            if ($installation->hasMonitoringConsent()) {
                return;
            }

            $installation->forceFill([

                'monitoring_consent_at' => now(),

                'monitoring_consent_revoked_at' => null,

            ])->save();

            $this->writeAudit(
                $installation,
                'installation.consent_granted',
                'Consentement à la supervision enregistré.'
            );

        }, 3);
    }

    public function revokeConsent(
        string $reference,
        string $token
    ): void {

        DB::transaction(function () use (
            $reference,
            $token
        ): void {

            $installation = $this->findByCredentials(
                $reference,
                $token
            );

            abort_unless($installation, 401);

            $installation = ClientInstallation::query()
                ->lockForUpdate()
                ->findOrFail($installation->id);

            abort_unless(
                $installation->matchesToken($token),
                401
            );

            $installation->forceFill([

                'monitoring_consent_revoked_at' => now(),

                'token_revoked_at' => now(),

            ])->save();

            $this->writeAudit(
                $installation,
                'installation.consent_revoked',
                'Consentement à la supervision retiré.'
            );

        }, 3);
    }

    // ============================================
    // RENOUVELLEMENT DES JETONS
    // ============================================

    public function rotateToken(
        ClientInstallation $installation
    ): array {

        $this->authorizeAdministrator();

        abort_unless($this->isEnabled(), 503);

        return DB::transaction(function () use (
            $installation
        ) {

            $installation = ClientInstallation::query()
                ->lockForUpdate()
                ->findOrFail($installation->id);

            abort_unless(
                $installation->isEnabled()
                && $installation->hasValidLicense(),
                403
            );

            $token = $this->generateToken();

            $installation->forceFill([

                'token_hash' => $this->hashToken($token),

                'token_issued_at' => now(),

                'token_expires_at' => now()->addDays(
                    $this->tokenLifetimeDays()
                ),

                'token_revoked_at' => null,

            ])->save();

            $this->writeAudit(
                $installation,
                'installation.token_rotated',
                'Jeton de supervision renouvelé.'
            );

            return $this->tokenResponse(
                $installation,
                $token
            );

        }, 3);
    }

    // ============================================
    // REVOCATION ADMINISTRATIVE
    // ============================================

    public function revokeToken(
        ClientInstallation $installation
    ): void {

        $this->authorizeAdministrator();

        DB::transaction(function () use (
            $installation
        ): void {

            $installation = ClientInstallation::query()
                ->lockForUpdate()
                ->findOrFail($installation->id);

            $installation->forceFill([

                'token_revoked_at' => now(),

            ])->save();

            $this->writeAudit(
                $installation,
                'installation.token_revoked',
                'Jeton de supervision révoqué.'
            );

        }, 3);
    }

    // ============================================
    // VERIFICATION DES LICENCES
    // ============================================

    private function lockLicense(
        License $license
    ): License {

        Order::query()
            ->whereKey($license->order_id)
            ->lockForUpdate()
            ->firstOrFail();

        return License::query()
            ->whereKey($license->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function validateLicense(
        License $license
    ): void {

        if (
            !$license->isActive()
            || $license->isBlocked()
            || !$license->hasMachine()
            || $license->isMachineBlocked()
        ) {

            throw ValidationException::withMessages([

                'license' =>
                    'Cette licence ne permet pas l’enregistrement de l’installation.',

            ]);
        }
    }

    // ============================================
    // GENERATION SECURISEE
    // ============================================

    private function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function hashToken(
        string $token
    ): string {

        return hash('sha256', $token);
    }

    private function tokenResponse(
        ClientInstallation $installation,
        string $token
    ): array {

        return [

            'installation_reference' =>
                $installation->reference,

            'access_token' => $token,

            'token_type' => 'Bearer',

            'expires_at' =>
                $installation->token_expires_at
                    ?->toIso8601String(),

        ];
    }

    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    private function authorizeAdministrator(): void
    {
        abort_unless(
            auth()->check()
            && (bool) auth()->user()->is_admin,
            403
        );
    }

    // ============================================
    // JOURNAL D'AUDIT
    // ============================================

    private function writeAudit(
        ClientInstallation $installation,
        string $action,
        string $description
    ): void {

        AuditLog::query()->forceCreate([

            'user_id' => auth()->id(),

            'action' => $action,

            'subject_type' => 'ClientInstallation',

            'subject_id' => $installation->id,

            'description' => $description,

            'metadata' => [

                'installation_reference' =>
                    $installation->reference,

                'license_id' =>
                    $installation->license_id,

            ],

            'ip_address' => app()->runningInConsole()
                ? null
                : request()->ip(),

        ]);
    }
}