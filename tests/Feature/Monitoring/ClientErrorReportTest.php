<?php

use App\Models\ApplicationError;
use App\Models\ClientInstallation;
use App\Models\License;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Str;

// ============================================
// CONFIGURATION DES TESTS
// ============================================

beforeEach(function () {

    Setting::set('desktop_monitoring_enabled', true);

    Setting::set('error_logging_enabled', true);

    Setting::set('error_logging_desktop_enabled', true);

    Setting::set('error_logging_minimum_level', 'error');

    Setting::set('error_reopen_resolved', true);

    Setting::set('desktop_report_rate_limit', 30);

    Setting::set('desktop_report_rate_window_seconds', 60);

    Setting::set('desktop_report_max_size_kb', 16);

});

// ============================================
// CREATION DES DONNEES FICTIVES
// ============================================

function monitoringReportInstallation(): array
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

            'registered_at' => now(),

            'is_enabled' => true,

            'health_status' => 'unknown',

            'monitoring_consent_at' => now(),

        ]);

    return [

        'user' => $user,

        'order' => $order,

        'license' => $license,

        'installation' => $installation,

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

function monitoringReportPayload(
    array $overrides = []
): array {

    return array_replace([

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

            'duration_ms' => 1500,

        ],

    ], $overrides);
}

// ============================================
// 01. RAPPORT VALIDE
// ============================================

test('an authenticated installation can submit an error report', function () {

    $data = monitoringReportInstallation();

    $payload = monitoringReportPayload();

    $response = $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $data['headers']

    );

    $response
        ->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('duplicate', false)
        ->assertJsonPath('recorded', true)
        ->assertJsonPath('filtered', false)
        ->assertJsonPath(
            'report_id',
            $payload['report_id']
        )
        ->assertJsonStructure([
            'error_reference',
            'received_at',
        ]);

});

// ============================================
// 02. ENREGISTREMENT DE L'INCIDENT
// ============================================

test('a valid report creates an application error', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )->assertStatus(201);

    $this->assertDatabaseHas('application_errors', [

        'source' => 'desktop',

        'level' => 'error',

        'category' => 'database',

        'error_code' => 'DATABASE_CONNECTION_FAILED',

        'occurrences' => 1,

        'status' => 'open',

    ]);

});

// ============================================
// 03. IDENTIFICATION DU CLIENT
// ============================================

test('the server identifies the correct customer', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )->assertStatus(201);

    $this->assertDatabaseHas('application_errors', [

        'user_id' => $data['user']->id,

    ]);

});

// ============================================
// 04. IDENTIFICATION DE LA LICENCE
// ============================================

test('the server identifies the correct license', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )->assertStatus(201);

    $this->assertDatabaseHas('application_errors', [

        'license_id' => $data['license']->id,

    ]);

});

// ============================================
// 05. IDENTIFICATION DE L'INSTALLATION
// ============================================

test('the server identifies the correct installation', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )->assertStatus(201);

    $this->assertDatabaseHas('application_errors', [

        'installation_reference' =>
            $data['installation']->reference,

    ]);

});

// ============================================
// 06. RAPPORT EN DOUBLE
// ============================================

test('duplicate reports are not recorded twice', function () {

    $data = monitoringReportInstallation();

    $payload = monitoringReportPayload();

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $data['headers']

    )->assertStatus(201);

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $data['headers']

    )
        ->assertOk()
        ->assertJsonPath('duplicate', true);

    $this->assertDatabaseCount(
        'client_error_reports',
        1
    );

    $this->assertDatabaseCount(
        'application_errors',
        1
    );

    expect(
        (int) ApplicationError::query()
            ->firstOrFail()
            ->occurrences
    )->toBe(1);

});

// ============================================
// 07. INCIDENTS REPETITIFS
// ============================================

test('different reports of the same error increase occurrences', function () {

    $data = monitoringReportInstallation();

    foreach (range(1, 2) as $index) {

        $this->postJson(

            '/api/v1/desktop/errors',

            monitoringReportPayload(),

            $data['headers']

        )->assertStatus(201);
    }

    $this->assertDatabaseCount(
        'application_errors',
        1
    );

    $this->assertDatabaseCount(
        'client_error_reports',
        2
    );

    expect(
        (int) ApplicationError::query()
            ->firstOrFail()
            ->occurrences
    )->toBe(2);

});

// ============================================
// 08. FILTRAGE PAR GRAVITE
// ============================================

test('reports below minimum severity are acknowledged as filtered', function () {

    $data = monitoringReportInstallation();

    $payload = monitoringReportPayload([

        'level' => 'warning',

    ]);

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $data['headers']

    )
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('filtered', true)
        ->assertJsonPath('recorded', false)
        ->assertJsonPath(
            'reason',
            'BELOW_MINIMUM_LEVEL'
        );

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

    $this->assertDatabaseHas('client_error_reports', [

        'report_id' => $payload['report_id'],

        'application_error_id' => null,

    ]);

});

// ============================================
// 09. DOUBLONS DES RAPPORTS FILTRES
// ============================================

test('filtered reports are also protected against duplicates', function () {

    $data = monitoringReportInstallation();

    $payload = monitoringReportPayload([

        'level' => 'warning',

    ]);

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $data['headers']

    )->assertOk();

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $data['headers']

    )
        ->assertOk()
        ->assertJsonPath('duplicate', true);

    $this->assertDatabaseCount(
        'client_error_reports',
        1
    );

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 10. CATEGORIE INVALIDE
// ============================================

test('unknown report categories are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'category' => 'unknown_category',

        ]),

        $data['headers']

    )
        ->assertStatus(422)
        ->assertJsonPath(
            'error.code',
            'INVALID_ERROR_REPORT'
        );

});

// ============================================
// 11. CODE TECHNIQUE INCONNU
// ============================================

test('unsupported technical error codes are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'error_code' => 'UNKNOWN_ERROR_CODE',

        ]),

        $data['headers']

    )
        ->assertStatus(422)
        ->assertJsonPath(
            'error.code',
            'UNSUPPORTED_ERROR_CODE'
        );

});

// ============================================
// 12. RAPPORT INCOMPLET - CORRIGE
// ============================================

test('incomplete reports are rejected', function () {

    $data = monitoringReportInstallation();

    // Envoyer un objet JSON incomplet,
    // et non un tableau JSON vide.

    $this->postJson(

        '/api/v1/desktop/errors',

        [

            'report_id' => (string) Str::uuid(),

        ],

        $data['headers']

    )
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath(
            'error.code',
            'INVALID_ERROR_REPORT'
        );

    $this->assertDatabaseCount(
        'client_error_reports',
        0
    );

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 13. IDENTIFIANT DE RAPPORT INVALIDE
// ============================================

test('invalid report identifiers are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'report_id' => 'invalid-uuid',

        ]),

        $data['headers']

    )->assertStatus(422);

});

// ============================================
// 14. DATE FUTURE
// ============================================

test('reports with future occurrence dates are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'occurred_at' =>
                now()->addDay()->toIso8601String(),

        ]),

        $data['headers']

    )->assertStatus(422);

});

// ============================================
// 15. VERSION INVALIDE
// ============================================

test('invalid application versions are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'application_version' =>
                str_repeat('A', 100),

        ]),

        $data['headers']

    )->assertStatus(422);

});

// ============================================
// 16. GRAVITE INVALIDE
// ============================================

test('invalid severity levels are rejected by the API', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'level' => 'invalid_level',

        ]),

        $data['headers']

    )->assertStatus(422);

});

// ============================================
// 17. RAPPORT TROP VOLUMINEUX
// ============================================

test('oversized reports are rejected', function () {

    $data = monitoringReportInstallation();

    Setting::set(
        'desktop_report_max_size_kb',
        1
    );

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'oversized_field' =>
                str_repeat('A', 3000),

        ]),

        $data['headers']

    )
        ->assertStatus(413)
        ->assertJsonPath(
            'error.code',
            'REPORT_TOO_LARGE'
        )
        ->assertJsonPath(
            'error.max_size_kb',
            1
        );

});

// ============================================
// 18. CONTENU NON JSON
// ============================================

test('non JSON reports are rejected', function () {

    $this->call(

        'POST',

        '/api/v1/desktop/errors',

        [],

        [],

        [],

        [

            'CONTENT_TYPE' => 'text/plain',

            'HTTP_ACCEPT' => 'application/json',

        ],

        'INVALID CONTENT'

    )
        ->assertStatus(415)
        ->assertJsonPath(
            'error.code',
            'UNSUPPORTED_CONTENT_TYPE'
        );

});

// ============================================
// 19. JSON MAL FORME
// ============================================

test('malformed JSON reports are rejected', function () {

    $this->call(

        'POST',

        '/api/v1/desktop/errors',

        [],

        [],

        [],

        [

            'CONTENT_TYPE' => 'application/json',

            'HTTP_ACCEPT' => 'application/json',

        ],

        '{INVALID_JSON'

    )
        ->assertStatus(400)
        ->assertJsonPath(
            'error.code',
            'INVALID_JSON_PAYLOAD'
        );

});

// ============================================
// 20. DONNEES CONFIDENTIELLES
// ============================================

test('confidential report fields are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'password' => 'FAKE_PASSWORD',

            'patient' => 'FAKE_PATIENT',

            'message' => 'FAKE_CONFIDENTIAL_MESSAGE',

        ]),

        $data['headers']

    )->assertStatus(422);

    $this->assertDatabaseCount(
        'client_error_reports',
        0
    );

});

// ============================================
// 21. METADONNEES INTERDITES
// ============================================

test('unapproved metadata fields are rejected', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'metadata' => [

                'password' => 'FAKE_PASSWORD',

            ],

        ]),

        $data['headers']

    )->assertStatus(422);

});

// ============================================
// 22. USURPATION D'IDENTITE
// ============================================

test('clients cannot override their authenticated identity', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'user_id' => 999999,

            'license_id' => 999999,

            'installation_reference' =>
                (string) Str::uuid(),

        ]),

        $data['headers']

    )->assertStatus(422);

    $this->assertDatabaseCount(
        'client_error_reports',
        0
    );

});

// ============================================
// 23. AUTHENTIFICATION ABSENTE
// ============================================

test('unauthenticated reports are rejected', function () {

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload()

    )
        ->assertStatus(401)
        ->assertJsonPath(
            'error.code',
            'AUTHENTICATION_REQUIRED'
        );

});

// ============================================
// 24. JETON INCORRECT
// ============================================

test('reports with invalid tokens are rejected', function () {

    $data = monitoringReportInstallation();

    $headers = $data['headers'];

    $headers['Authorization'] =
        'Bearer ' . bin2hex(random_bytes(32));

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $headers

    )
        ->assertStatus(401)
        ->assertJsonPath(
            'error.code',
            'INSTALLATION_UNAUTHORIZED'
        );

});

// ============================================
// 25. LIMITATION DES REQUETES
// ============================================

test('installation rate limits follow administrative settings', function () {

    $data = monitoringReportInstallation();

    Setting::set(
        'desktop_report_rate_limit',
        2
    );

    foreach (range(1, 2) as $index) {

        $this->postJson(

            '/api/v1/desktop/errors',

            monitoringReportPayload(),

            $data['headers']

        )->assertStatus(201);
    }

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )
        ->assertStatus(429)
        ->assertJsonPath(
            'error.code',
            'RATE_LIMIT_EXCEEDED'
        )
        ->assertHeader('Retry-After');

});

// ============================================
// 26. DESACTIVATION DE LA SUPERVISION
// ============================================

test('disabled monitoring rejects incoming reports', function () {

    $data = monitoringReportInstallation();

    Setting::set(
        'desktop_monitoring_enabled',
        false
    );

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )
        ->assertStatus(503)
        ->assertJsonPath(
            'error.code',
            'MONITORING_DISABLED'
        );

});

// ============================================
// 27. DESACTIVATION DE LA COLLECTE CLIENT
// ============================================

test('disabled desktop logging rejects incoming reports', function () {

    $data = monitoringReportInstallation();

    Setting::set(
        'error_logging_desktop_enabled',
        false
    );

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )
        ->assertStatus(403)
        ->assertJsonPath(
            'error.code',
            'REPORTING_NOT_AUTHORIZED'
        );

});

// ============================================
// 28. ACTUALISATION DE L'ACTIVITE
// ============================================

test('accepted reports update installation activity', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload(),

        $data['headers']

    )->assertStatus(201);

    $installation = $data['installation']->refresh();

    expect($installation->last_seen_at)
        ->not->toBeNull();

    expect($installation->last_error_at)
        ->not->toBeNull();

});

// ============================================
// 29. ACTUALISATION DE LA VERSION
// ============================================

test('accepted reports update the application version', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        monitoringReportPayload([

            'application_version' => '9.9.9',

        ]),

        $data['headers']

    )->assertStatus(201);

    expect(
        $data['installation']
            ->refresh()
            ->application_version
    )->toBe('9.9.9');

});

// ============================================
// 30. ISOLATION DES INSTALLATIONS
// ============================================

test('report identifiers are isolated between installations', function () {

    $first = monitoringReportInstallation();

    $second = monitoringReportInstallation();

    $payload = monitoringReportPayload();

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $first['headers']

    )->assertStatus(201);

    $this->postJson(

        '/api/v1/desktop/errors',

        $payload,

        $second['headers']

    )->assertStatus(201);

    $this->assertDatabaseCount(
        'client_error_reports',
        2
    );

    $this->assertDatabaseCount(
        'application_errors',
        2
    );

});

// ============================================
// 31. REFUS DES TABLEAUX JSON - NOUVEAU
// ============================================

test('JSON arrays are rejected by the API', function () {

    $data = monitoringReportInstallation();

    $this->postJson(

        '/api/v1/desktop/errors',

        [],

        $data['headers']

    )
        ->assertStatus(400)
        ->assertJsonPath('success', false)
        ->assertJsonPath(
            'error.code',
            'INVALID_JSON_PAYLOAD'
        );

    $this->assertDatabaseCount(
        'client_error_reports',
        0
    );

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});