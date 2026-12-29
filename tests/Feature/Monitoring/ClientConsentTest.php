<?php

use App\Models\AuditLog;
use App\Models\ClientInstallation;
use App\Models\License;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClientAuthenticationService;
use Illuminate\Support\Str;

// ============================================
// CONFIGURATION DES TESTS
// ============================================

beforeEach(function () {

    Setting::set('desktop_monitoring_enabled', true);

    Setting::set('desktop_token_lifetime_days', 30);

    Setting::set('error_logging_enabled', true);

    Setting::set('error_logging_desktop_enabled', true);

    Setting::set('error_logging_minimum_level', 'error');

    Setting::set('desktop_report_rate_limit', 30);

    Setting::set('desktop_report_rate_window_seconds', 60);

    Setting::set('desktop_report_max_size_kb', 16);

});

// ============================================
// CREATION DES DONNEES FICTIVES
// ============================================

function monitoringConsentInstallation(
    bool $consent = false
): array {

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

        'activated_at' => now(),

    ])->save();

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

        'user' => $user,

        'order' => $order,

        'license' => $license,

        'installation' => $installation,

        'reference' => $installation->reference,

        'token' => $token,

        'headers' => [

            'Accept' => 'application/json',

            'Authorization' => 'Bearer ' . $token,

            'X-Installation-Reference' =>
                $installation->reference,

        ],

    ];
}

// ============================================
// RAPPORT TECHNIQUE FICTIF
// ============================================

function monitoringConsentReport(): array
{
    return [

        'report_id' => (string) Str::uuid(),

        'application_version' => '5.0.1',

        'level' => 'error',

        'category' => 'database',

        'error_code' => 'DATABASE_CONNECTION_FAILED',

        'occurred_at' =>
            now()->subMinute()->toIso8601String(),

        'metadata' => [

            'database_available' => false,

            'retry_count' => 2,

        ],

    ];
}

// ============================================
// 01. CONSENTEMENT EXPLICITE
// ============================================

test('a client can grant monitoring consent', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    )
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('monitoring_consent', true);

    $installation = $data['installation']->refresh();

    expect($installation->hasMonitoringConsent())
        ->toBeTrue();

    expect($installation->monitoring_consent_at)
        ->not->toBeNull();

    expect($installation->monitoring_consent_revoked_at)
        ->toBeNull();

});

// ============================================
// 02. CONSENTEMENT OBLIGATOIRE
// ============================================

test('monitoring consent must be explicitly accepted', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => false],

        $data['headers']

    )->assertStatus(422);

    expect(
        $data['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeFalse();

});

// ============================================
// 03. CONSENTEMENT ABSENT
// ============================================

test('missing consent is rejected', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        [],

        $data['headers']

    )->assertStatus(422);

    expect(
        $data['installation']
            ->refresh()
            ->monitoring_consent_at
    )->toBeNull();

});

// ============================================
// 04. AUTHENTIFICATION AVANT CONSENTEMENT
// ============================================

test('installations cannot authenticate before granting consent', function () {

    $data = monitoringConsentInstallation();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(

            $data['reference'],

            $data['token']

        );

    expect($result)->toBeNull();

});

// ============================================
// 05. AUTHENTIFICATION APRES CONSENTEMENT
// ============================================

test('installations can authenticate after granting consent', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    )->assertOk();

    $result = app(ClientAuthenticationService::class)
        ->authenticate(

            $data['reference'],

            $data['token']

        );

    expect($result)
        ->toBeInstanceOf(ClientInstallation::class);

    expect($result->id)
        ->toBe($data['installation']->id);

});

// ============================================
// 06. RAPPORT AVANT CONSENTEMENT
// ============================================

test('error reports are rejected before consent', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringConsentReport(),

        $data['headers']

    )
        ->assertStatus(401)
        ->assertJsonPath(
            'error.code',
            'INSTALLATION_UNAUTHORIZED'
        );

    $this->assertDatabaseCount(
        'client_error_reports',
        0
    );

});

// ============================================
// 07. RAPPORT APRES CONSENTEMENT
// ============================================

test('error reports are accepted after consent', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    )->assertOk();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringConsentReport(),

        $data['headers']

    )->assertStatus(201);

    $this->assertDatabaseCount(
        'client_error_reports',
        1
    );

});

// ============================================
// 08. RETRAIT DU CONSENTEMENT
// ============================================

test('a client can withdraw monitoring consent', function () {

    $data = monitoringConsentInstallation(true);

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('monitoring_consent', false);

    $installation = $data['installation']->refresh();

    expect($installation->hasMonitoringConsent())
        ->toBeFalse();

    expect($installation->monitoring_consent_revoked_at)
        ->not->toBeNull();

});

// ============================================
// 09. REVOCATION AUTOMATIQUE DU JETON
// ============================================

test('withdrawing consent automatically revokes the token', function () {

    $data = monitoringConsentInstallation(true);

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )->assertOk();

    $installation = $data['installation']->refresh();

    expect($installation->token_revoked_at)
        ->not->toBeNull();

    expect($installation->hasValidToken())
        ->toBeFalse();

    expect(
        $installation->matchesToken($data['token'])
    )->toBeFalse();

});

// ============================================
// 10. REFUS DES RAPPORTS APRES RETRAIT
// ============================================

test('reports are rejected after consent withdrawal', function () {

    $data = monitoringConsentInstallation(true);

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )->assertOk();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringConsentReport(),

        $data['headers']

    )
        ->assertStatus(401)
        ->assertJsonPath(
            'error.code',
            'INSTALLATION_UNAUTHORIZED'
        );

    $this->assertDatabaseCount(
        'client_error_reports',
        0
    );

});

// ============================================
// 11. CONSENTEMENT REPETITIF
// ============================================

test('granting consent twice does not duplicate audit records', function () {

    $data = monitoringConsentInstallation();

    foreach (range(1, 2) as $index) {

        $this->postJson(

            '/api/v1/desktop/consent/grant',

            ['consent' => true],

            $data['headers']

        )->assertOk();
    }

    expect(

        AuditLog::query()

            ->where(
                'action',
                'installation.consent_granted'
            )

            ->where(
                'subject_id',
                $data['installation']->id
            )

            ->count()

    )->toBe(1);

});

// ============================================
// 12. RETRAIT REPETITIF
// ============================================

test('withdrawing consent twice does not duplicate audit records', function () {

    $data = monitoringConsentInstallation(true);

    foreach (range(1, 2) as $index) {

        $this->postJson(

            '/api/v1/desktop/consent/revoke',

            [],

            $data['headers']

        )->assertOk();
    }

    expect(

        AuditLog::query()

            ->where(
                'action',
                'installation.consent_revoked'
            )

            ->where(
                'subject_id',
                $data['installation']->id
            )

            ->count()

    )->toBe(1);

});

// ============================================
// 13. AUTHENTIFICATION ABSENTE
// ============================================

test('consent cannot be granted without credentials', function () {

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true]

    )->assertStatus(401);

});

// ============================================
// 14. JETON INCORRECT
// ============================================

test('invalid tokens cannot grant consent', function () {

    $data = monitoringConsentInstallation();

    $headers = $data['headers'];

    $headers['Authorization'] =
        'Bearer ' . bin2hex(random_bytes(32));

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $headers

    )->assertStatus(401);

    expect(
        $data['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeFalse();

});

// ============================================
// 15. JETON EXPIRE
// ============================================

test('expired tokens cannot grant consent', function () {

    $data = monitoringConsentInstallation();

    $data['installation']->forceFill([

        'token_expires_at' => now()->subMinute(),

    ])->save();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    )->assertStatus(401);

    expect(
        $data['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeFalse();

});

// ============================================
// 16. INSTALLATION INCONNUE
// ============================================

test('unknown installations cannot grant consent', function () {

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        [

            'Authorization' =>
                'Bearer ' . bin2hex(random_bytes(32)),

            'X-Installation-Reference' =>
                (string) Str::uuid(),

        ]

    )->assertStatus(401);

});

// ============================================
// 17. ISOLATION DES INSTALLATIONS
// ============================================

test('clients cannot grant consent for another installation', function () {

    $first = monitoringConsentInstallation();

    $second = monitoringConsentInstallation();

    $headers = $first['headers'];

    $headers['X-Installation-Reference'] =
        $second['reference'];

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $headers

    )->assertStatus(401);

    expect(
        $first['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeFalse();

    expect(
        $second['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeFalse();

});

// ============================================
// 18. JOURNALISATION DU CONSENTEMENT
// ============================================

test('granting consent creates an audit record', function () {

    $data = monitoringConsentInstallation();

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    )->assertOk();

    $this->assertDatabaseHas('audit_logs', [

        'action' => 'installation.consent_granted',

        'subject_type' => 'ClientInstallation',

        'subject_id' => $data['installation']->id,

    ]);

});

// ============================================
// 19. JOURNALISATION DU RETRAIT
// ============================================

test('withdrawing consent creates an audit record', function () {

    $data = monitoringConsentInstallation(true);

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )->assertOk();

    $this->assertDatabaseHas('audit_logs', [

        'action' => 'installation.consent_revoked',

        'subject_type' => 'ClientInstallation',

        'subject_id' => $data['installation']->id,

    ]);

});

// ============================================
// 20. CONFIDENTIALITE DES JETONS
// ============================================

test('consent responses and audit records never expose tokens', function () {

    $data = monitoringConsentInstallation();

    $response = $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    );

    $response->assertOk();

    expect($response->getContent())
        ->not->toContain($data['token']);

    $audit = AuditLog::query()

        ->where(
            'action',
            'installation.consent_granted'
        )

        ->where(
            'subject_id',
            $data['installation']->id
        )

        ->firstOrFail();

    expect($audit->toJson())
        ->not->toContain($data['token']);

    expect($audit->toJson())
        ->not->toContain(
            hash('sha256', $data['token'])
        );

});

// ============================================
// 21. RENOUVELLEMENT APRES RETRAIT
// ============================================

test('token rotation does not automatically restore consent', function () {

    $data = monitoringConsentInstallation(true);

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )->assertOk();

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $service = app(ClientAuthenticationService::class);

    $result = $service->rotateToken(

        $data['installation']

    );

    $installation = $data['installation']->refresh();

    expect($installation->hasValidToken())
        ->toBeTrue();

    expect($installation->hasMonitoringConsent())
        ->toBeFalse();

    expect(

        $service->authenticate(

            $data['reference'],

            $result['access_token']

        )

    )->toBeNull();

});

// ============================================
// 22. NOUVEAU CONSENTEMENT APRES RENOUVELLEMENT
// ============================================

test('clients can grant consent again after token rotation', function () {

    $data = monitoringConsentInstallation(true);

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )->assertOk();

    $admin = User::factory()->create([

        'is_admin' => true,

    ]);

    $this->actingAs($admin);

    $service = app(ClientAuthenticationService::class);

    $result = $service->rotateToken(

        $data['installation']

    );

    auth()->logout();

    $headers = $data['headers'];

    $headers['Authorization'] =
        'Bearer ' . $result['access_token'];

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $headers

    )->assertOk();

    expect(
        $data['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeTrue();

    expect(

        $service->authenticate(

            $data['reference'],

            $result['access_token']

        )

    )->toBeInstanceOf(ClientInstallation::class);

});

// ============================================
// 23. SUPERVISION GENERALE DESACTIVEE
// ============================================

test('consent cannot be granted while monitoring is disabled', function () {

    $data = monitoringConsentInstallation();

    Setting::set(
        'desktop_monitoring_enabled',
        false
    );

    $this->postJson(

        '/api/v1/desktop/consent/grant',

        ['consent' => true],

        $data['headers']

    )->assertStatus(401);

    expect(
        $data['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeFalse();

});

// ============================================
// 24. RETRAIT MALGRE SUPERVISION DESACTIVEE
// ============================================

test('clients can withdraw consent while monitoring is disabled', function () {

    $data = monitoringConsentInstallation(true);

    Setting::set(
        'desktop_monitoring_enabled',
        false
    );

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $data['headers']

    )
        ->assertOk()
        ->assertJsonPath('monitoring_consent', false);

    $installation = $data['installation']->refresh();

    expect($installation->hasMonitoringConsent())
        ->toBeFalse();

    expect($installation->token_revoked_at)
        ->not->toBeNull();

});

// ============================================
// 25. RETRAIT NON AUTORISE
// ============================================

test('clients cannot withdraw consent for another installation', function () {

    $first = monitoringConsentInstallation(true);

    $second = monitoringConsentInstallation(true);

    $headers = $first['headers'];

    $headers['X-Installation-Reference'] =
        $second['reference'];

    $this->postJson(

        '/api/v1/desktop/consent/revoke',

        [],

        $headers

    )->assertStatus(401);

    expect(
        $first['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeTrue();

    expect(
        $second['installation']
            ->refresh()
            ->hasMonitoringConsent()
    )->toBeTrue();

});