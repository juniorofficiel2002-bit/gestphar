<?php

use App\Models\AuditLog;
use App\Models\BlockedMachine;
use App\Models\ClientInstallation;
use App\Models\License;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClientAuthenticationService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

// ============================================
// CONFIGURATION DES TESTS
// ============================================

beforeEach(function () {

    Setting::set('desktop_monitoring_enabled', true);

    Setting::set('desktop_token_lifetime_days', 30);

    Setting::set('error_logging_enabled', true);

    Setting::set('error_logging_desktop_enabled', true);

    Setting::set('desktop_health_reporting_enabled', true);

    Setting::set('desktop_diagnostics_enabled', false);

});

// ============================================
// CREATION D'UNE LICENCE FICTIVE
// ============================================

function monitoringCreateLicense(): License
{
    if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
        throw new \RuntimeException('Isolated SQLite test database required');
    }
    \Illuminate\Support\Facades\Http::fake();
    \Illuminate\Support\Facades\Mail::fake();
    \Illuminate\Support\Facades\Notification::fake();

    $user = User::factory()->create([

        'is_admin' => false,

    ]);

    $order = Order::query()->create([

        'reference' => 'TEST-' . Str::uuid(),

        'user_id' => $user->id,

        'email' => $user->email,

        'phone' => '0000000000',

        'amount' => 1000,

        'currency' => 'CDF',

        'status' => 'pending',

        'updates_expires_at' => now()->addYear(),

    ]);

    // Use the real administrative confirmation path in isolated tests.
    $guard = auth()->guard();
    $previousUser = $guard->user();
    $administrator = User::factory()->create(['is_admin' => true]);
    $guard->setUser($administrator);
    try {
        $order = app(\App\Services\PaymentConfirmationService::class)
            ->confirmManually($order, 'Confirmation externe fictive pour test');
        $license = License::query()->where('order_id', $order->id)->firstOrFail();
    } finally {
        if ($previousUser) {
            $guard->setUser($previousUser);
        } else {
            $guard->forgetUser();
        }
    }

    $license->forceFill([

        'machine_id' => 'TEST-MACHINE-' . Str::uuid(),

        'reset_count' => 0,

        'max_resets' => 3,

        'last_reset_at' => null,

        'activated_at' => now(),

    ])->save();

    return $license->refresh();
}

// ============================================
// CREATION D'UNE INSTALLATION FICTIVE
// ============================================

function monitoringCreateInstallation(
    bool $consent = true
): array {

    $license = monitoringCreateLicense();

    $token = bin2hex(random_bytes(32));

    $installation = ClientInstallation::query()
        ->forceCreate([

            'reference' => (string) Str::uuid(),

            'license_id' => $license->id,

            'machine_hash' => hash(
                'sha256',
                $license->machine_id
            ),

            'token_hash' => hash(
                'sha256',
                $token
            ),

            'token_issued_at' => now(),

            'token_expires_at' => now()->addDays(30),

            'token_revoked_at' => null,

            'registered_at' => now(),

            'is_enabled' => true,

            'health_status' => 'unknown',

            'monitoring_consent_at' =>
                $consent ? now() : null,

            'monitoring_consent_revoked_at' => null,

        ]);

    return [

        'installation' => $installation,

        'license' => $license,

        'token' => $token,

        'reference' => $installation->reference,

    ];
}

// ============================================
// 01. AUTHENTIFICATION VALIDE
// ============================================

test('a valid installation can authenticate', function () {

    $data = monitoringCreateInstallation();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)
        ->toBeInstanceOf(ClientInstallation::class);

    expect($result->id)
        ->toBe($data['installation']->id);

    expect($result->canAuthenticate())
        ->toBeTrue();

});

// ============================================
// 02. INSTALLATION INCONNUE
// ============================================

test('unknown installations cannot authenticate', function () {

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            (string) Str::uuid(),
            bin2hex(random_bytes(32))
        );

    expect($result)->toBeNull();

});

// ============================================
// 03. JETON INCORRECT
// ============================================

test('invalid tokens are rejected', function () {

    $data = monitoringCreateInstallation();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            bin2hex(random_bytes(32))
        );

    expect($result)->toBeNull();

});

// ============================================
// 04. JETON MAL FORME
// ============================================

test('malformed tokens are rejected', function () {

    $data = monitoringCreateInstallation();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            'invalid-token'
        );

    expect($result)->toBeNull();

});

// ============================================
// 05. JETON EXPIRE
// ============================================

test('expired tokens cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    $data['installation']->forceFill([

        'token_expires_at' => now()->subMinute(),

    ])->save();

    expect(
        $data['installation']->refresh()->hasValidToken()
    )->toBeFalse();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 06. JETON REVOQUE
// ============================================

test('revoked tokens cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    $data['installation']->forceFill([

        'token_revoked_at' => now(),

    ])->save();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 07. INSTALLATION DESACTIVEE
// ============================================

test('disabled installations cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    $data['installation']->forceFill([

        'is_enabled' => false,

        'disabled_at' => now(),

    ])->save();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 08. LICENCE BLOQUEE
// ============================================

test('blocked licenses cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    $data['license']->order()->update([

        'status' => 'blocked',

    ]);

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 09. COMMANDE NON PAYEE
// ============================================

test('unpaid licenses cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    $data['license']->order()->update([

        'status' => 'pending',

    ]);

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 10. STATION BLOQUEE
// ============================================

test('blocked machines cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    BlockedMachine::query()->create([

        'license_id' => $data['license']->id,

        'machine_id' => $data['license']->machine_id,

        'reason' => 'Automated security test',

        'unlock_code' => Str::random(32),

        'blocked_at' => now(),

        'unlocked_at' => null,

    ]);

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 11. CHANGEMENT DE STATION
// ============================================

test('installations cannot authenticate after machine changes', function () {

    $data = monitoringCreateInstallation();

    $data['license']->update([

        'machine_id' => 'NEW-MACHINE-' . Str::uuid(),

    ]);

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 12. ABSENCE DE CONSENTEMENT
// ============================================

test('installations without consent cannot authenticate', function () {

    $data = monitoringCreateInstallation(false);

    expect(
        $data['installation']->hasMonitoringConsent()
    )->toBeFalse();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 13. CONSENTEMENT RETIRE
// ============================================

test('installations with withdrawn consent cannot authenticate', function () {

    $data = monitoringCreateInstallation();

    $data['installation']->forceFill([

        'monitoring_consent_revoked_at' => now(),

    ])->save();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 14. SUPERVISION DESACTIVEE
// ============================================

test('monitoring can be disabled globally', function () {

    $data = monitoringCreateInstallation();

    Setting::set(
        'desktop_monitoring_enabled',
        false
    );

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $data['reference'],
            $data['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 15. CONFIDENTIALITE DES JETONS
// ============================================

test('installation secrets are hidden from serialization', function () {

    $data = monitoringCreateInstallation();

    $installation = $data['installation']->refresh();

    expect($installation->token_hash)
        ->toBe(hash('sha256', $data['token']));

    expect($installation->token_hash)
        ->not->toBe($data['token']);

    $serialized = $installation->toArray();

    expect(array_key_exists(
        'token_hash',
        $serialized
    ))->toBeFalse();

    expect(array_key_exists(
        'machine_hash',
        $serialized
    ))->toBeFalse();

    expect($installation->toJson())
        ->not->toContain($data['token']);

});

// ============================================
// 16. ISOLATION DES INSTALLATIONS
// ============================================

test('tokens cannot be used by another installation', function () {

    $first = monitoringCreateInstallation();

    $second = monitoringCreateInstallation();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(
            $first['reference'],
            $second['token']
        );

    expect($result)->toBeNull();

});

// ============================================
// 17. ENREGISTREMENT ADMINISTRATIF
// ============================================

test('administrators can register installations', function () {

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $license = monitoringCreateLicense();

    $result = app(ClientAuthenticationService::class)
        ->register($license);

    expect($result)
        ->toHaveKeys([

            'installation_reference',

            'access_token',

            'token_type',

            'expires_at',

        ]);

    expect(strlen($result['access_token']))
        ->toBe(64);

    expect($result['token_type'])
        ->toBe('Bearer');

    $installation = ClientInstallation::query()
        ->where(
            'reference',
            $result['installation_reference']
        )
        ->firstOrFail();

    expect($installation->license_id)
        ->toBe($license->id);

    expect($installation->hasMonitoringConsent())
        ->toBeFalse();

    expect($installation->token_hash)
        ->toBe(hash(
            'sha256',
            $result['access_token']
        ));

    $this->assertDatabaseHas('audit_logs', [

        'user_id' => $admin->id,

        'action' => 'installation.registered',

        'subject_id' => $installation->id,

    ]);

});

// ============================================
// 18. REFUS DES UTILISATEURS NON ADMIN
// ============================================

test('regular users cannot register installations', function () {

    $user = User::factory()->create([

        'is_admin' => false,

    ]);

    $this->actingAs($user);

    $license = monitoringCreateLicense();

    try {

        app(ClientAuthenticationService::class)
            ->register($license);

        $this->fail(
            'A regular user was allowed to register an installation.'
        );

    } catch (HttpException $exception) {

        expect($exception->getStatusCode())
            ->toBe(403);

    }

    $this->assertDatabaseCount(
        'client_installations',
        0
    );

});

// ============================================
// 19. DUREE CONFIGURABLE DES JETONS
// ============================================

test('token lifetime follows administrative settings', function () {

    Setting::set(
        'desktop_token_lifetime_days',
        45
    );

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $this->freezeTime();

    $license = monitoringCreateLicense();

    $service = app(ClientAuthenticationService::class);

    expect($service->tokenLifetimeDays())
        ->toBe(45);

    $result = $service->register($license);

    $installation = ClientInstallation::query()
        ->where(
            'reference',
            $result['installation_reference']
        )
        ->firstOrFail();

    expect(
        $installation->token_expires_at->timestamp
    )->toBe(
        now()->addDays(45)->timestamp
    );

});

// ============================================
// 20. PROTECTION CONTRE LES DOUBLONS
// ============================================

test('the same installation cannot be registered twice', function () {

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $license = monitoringCreateLicense();

    $service = app(ClientAuthenticationService::class);

    $service->register($license);

    expect(fn () =>
        $service->register($license)
    )->toThrow(ValidationException::class);

    $this->assertDatabaseCount(
        'client_installations',
        1
    );

});

// ============================================
// 21. RENOUVELLEMENT DES JETONS
// ============================================

test('token rotation invalidates the previous token', function () {

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $data = monitoringCreateInstallation();

    $service = app(ClientAuthenticationService::class);

    $result = $service->rotateToken(
        $data['installation']
    );

    expect($result['access_token'])
        ->not->toBe($data['token']);

    expect(
        $service->authenticate(
            $data['reference'],
            $data['token']
        )
    )->toBeNull();

    expect(
        $service->authenticate(
            $data['reference'],
            $result['access_token']
        )
    )->toBeInstanceOf(ClientInstallation::class);

    $this->assertDatabaseHas('audit_logs', [

        'action' => 'installation.token_rotated',

        'subject_id' => $data['installation']->id,

    ]);

});

// ============================================
// 22. REVOCATION ADMINISTRATIVE
// ============================================

test('administrators can revoke installation tokens', function () {

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $data = monitoringCreateInstallation();

    $service = app(ClientAuthenticationService::class);

    $service->revokeToken(
        $data['installation']
    );

    expect(
        $data['installation']->refresh()->token_revoked_at
    )->not->toBeNull();

    expect(
        $service->authenticate(
            $data['reference'],
            $data['token']
        )
    )->toBeNull();

    $this->assertDatabaseHas('audit_logs', [

        'action' => 'installation.token_revoked',

        'subject_id' => $data['installation']->id,

    ]);

});

// ============================================
// 23. AUTORISATION DES RAPPORTS D'ERREURS
// ============================================

test('error reporting follows administrative settings', function () {

    $data = monitoringCreateInstallation();

    $installation = $data['installation'];

    expect($installation->canReportErrors())
        ->toBeTrue();

    Setting::set(
        'error_logging_desktop_enabled',
        false
    );

    expect($installation->canReportErrors())
        ->toBeFalse();

    expect($installation->canAuthenticate())
        ->toBeTrue();

});

// ============================================
// 24. AUTORISATION DES RAPPORTS DE SANTE
// ============================================

test('health reporting follows administrative settings', function () {

    $data = monitoringCreateInstallation();

    $installation = $data['installation'];

    expect($installation->canReportHealth())
        ->toBeTrue();

    Setting::set(
        'desktop_health_reporting_enabled',
        false
    );

    expect($installation->canReportHealth())
        ->toBeFalse();

});

// ============================================
// 25. AUTORISATION DES DIAGNOSTICS
// ============================================

test('diagnostics follow administrative settings', function () {

    $data = monitoringCreateInstallation();

    $installation = $data['installation'];

    expect($installation->canReportDiagnostics())
        ->toBeFalse();

    Setting::set(
        'desktop_diagnostics_enabled',
        true
    );

    expect($installation->canReportDiagnostics())
        ->toBeTrue();

});