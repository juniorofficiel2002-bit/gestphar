<?php

use App\Models\ApplicationError;
use App\Models\Setting;
use App\Models\User;
use App\Services\ErrorAlertService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// ============================================
// CONFIGURATION DES TESTS
// ============================================

beforeEach(function () {

    Setting::set('error_alerts_enabled', true);

    Setting::set('error_alert_threshold', 10);

    Setting::set('error_alert_cooldown_minutes', 60);

    Setting::set('error_logging_enabled', true);

    Setting::set('error_logging_system_enabled', true);

    Setting::set('error_logging_minimum_level', 'error');

});

// ============================================
// CREATION DES INCIDENTS FICTIFS
// ============================================

function monitoringAlertError(
    array $overrides = []
): ApplicationError {

    return ApplicationError::query()->create(

        array_replace([

            'reference' => (string) Str::uuid(),

            'fingerprint' => hash(
                'sha256',
                (string) Str::uuid()
            ),

            'source' => ApplicationError::SOURCE_SYSTEM,

            'level' => ApplicationError::LEVEL_ERROR,

            'category' => 'diagnostic',

            'error_code' => 'AUTOMATED_ALERT_TEST',

            'title' => 'Automated technical alert test',

            'environment' => 'testing',

            'application_version' => '5.0.1',

            'occurrences' => 1,

            'status' => ApplicationError::STATUS_OPEN,

            'first_seen_at' => now(),

            'last_seen_at' => now(),

            'metadata' => [],

        ], $overrides)

    );
}

// ============================================
// CREATION DES ADMINISTRATEURS FICTIFS
// ============================================

function monitoringAlertAdministrator(
    string $locale = 'fr'
): User {

    return User::factory()->create([

        'is_admin' => true,

        'locale' => $locale,

    ]);
}

// ============================================
// 01. ACTIVATION DES ALERTES
// ============================================

test('technical alerts can be enabled', function () {

    expect(
        app(ErrorAlertService::class)->isEnabled()
    )->toBeTrue();

});

// ============================================
// 02. DESACTIVATION DES ALERTES
// ============================================

test('technical alerts can be disabled', function () {

    Setting::set('error_alerts_enabled', false);

    expect(
        app(ErrorAlertService::class)->isEnabled()
    )->toBeFalse();

});

// ============================================
// 03. SEUIL CONFIGURABLE
// ============================================

test('alert thresholds follow administrative settings', function () {

    Setting::set('error_alert_threshold', 25);

    expect(
        app(ErrorAlertService::class)->threshold()
    )->toBe(25);

});

// ============================================
// 04. PROTECTION DU SEUIL MINIMAL
// ============================================

test('alert thresholds cannot be lower than one', function () {

    Setting::set('error_alert_threshold', 0);

    expect(
        app(ErrorAlertService::class)->threshold()
    )->toBe(1);

});

// ============================================
// 05. PROTECTION DU SEUIL MAXIMAL
// ============================================

test('alert thresholds are bounded', function () {

    Setting::set('error_alert_threshold', 2000000);

    expect(
        app(ErrorAlertService::class)->threshold()
    )->toBe(1000000);

});

// ============================================
// 06. INTERVALLE CONFIGURABLE
// ============================================

test('alert cooldown follows administrative settings', function () {

    Setting::set(
        'error_alert_cooldown_minutes',
        120
    );

    expect(
        app(ErrorAlertService::class)
            ->cooldownMinutes()
    )->toBe(120);

});

// ============================================
// 07. INTERVALLE MINIMAL
// ============================================

test('alert cooldown cannot be lower than one minute', function () {

    Setting::set(
        'error_alert_cooldown_minutes',
        0
    );

    expect(
        app(ErrorAlertService::class)
            ->cooldownMinutes()
    )->toBe(1);

});

// ============================================
// 08. INTERVALLE MAXIMAL
// ============================================

test('alert cooldown has a maximum duration', function () {

    Setting::set(
        'error_alert_cooldown_minutes',
        20000
    );

    expect(
        app(ErrorAlertService::class)
            ->cooldownMinutes()
    )->toBe(10080);

});

// ============================================
// 09. INCIDENT SOUS LE SEUIL
// ============================================

test('ordinary errors below the threshold do not trigger alerts', function () {

    $error = monitoringAlertError([

        'occurrences' => 9,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeFalse();

});

// ============================================
// 10. INCIDENT AU SEUIL
// ============================================

test('errors reaching the threshold trigger alerts', function () {

    $error = monitoringAlertError([

        'occurrences' => 10,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeTrue();

});

// ============================================
// 11. INCIDENT CRITIQUE
// ============================================

test('critical incidents trigger alerts immediately', function () {

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'occurrences' => 1,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeTrue();

});

// ============================================
// 12. INCIDENT DE NIVEAU ALERT
// ============================================

test('alert severity triggers immediate notifications', function () {

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_ALERT,

        'occurrences' => 1,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeTrue();

});

// ============================================
// 13. INCIDENT URGENT
// ============================================

test('emergency incidents trigger immediate notifications', function () {

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_EMERGENCY,

        'occurrences' => 1,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeTrue();

});

// ============================================
// 14. INCIDENT RESOLU
// ============================================

test('resolved incidents do not trigger alerts', function () {

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'occurrences' => 100,

        'status' => ApplicationError::STATUS_RESOLVED,

        'resolved_at' => now(),

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeFalse();

});

// ============================================
// 15. INCIDENT IGNORE
// ============================================

test('ignored incidents do not trigger alerts', function () {

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'occurrences' => 100,

        'status' => ApplicationError::STATUS_IGNORED,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeFalse();

});

// ============================================
// 16. INCIDENT EN COURS DE TRAITEMENT
// ============================================

test('investigating critical incidents remain eligible for alerts', function () {

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'status' => ApplicationError::STATUS_INVESTIGATING,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->shouldAlert($error)
    )->toBeTrue();

});

// ============================================
// 17. DESACTIVATION GENERALE
// ============================================

test('disabled alerts prevent critical notifications', function () {

    Setting::set('error_alerts_enabled', false);

    $admin = monitoringAlertAdministrator();

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    $service = app(ErrorAlertService::class);

    expect($service->shouldAlert($error))
        ->toBeFalse();

    expect($service->notify($error))
        ->toBeFalse();

    $this->assertDatabaseCount(
        'notifications',
        0
    );

});

// ============================================
// 18. ABSENCE D'ADMINISTRATEUR
// ============================================

test('alerts are not sent when no administrator exists', function () {

    User::factory()->create([

        'is_admin' => false,

    ]);

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeFalse();

    $this->assertDatabaseCount(
        'notifications',
        0
    );

    expect(
        Cache::has(
            'gestphar:error-alert:' . $error->reference
        )
    )->toBeFalse();

});

// ============================================
// 19. NOTIFICATION ADMINISTRATIVE
// ============================================

test('critical incidents create database notifications', function () {

    $admin = monitoringAlertAdministrator();

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $this->assertDatabaseCount(
        'notifications',
        1
    );

    $this->assertDatabaseHas('notifications', [

        'notifiable_type' => $admin->getMorphClass(),

        'notifiable_id' => $admin->id,

        'read_at' => null,

    ]);

});

// ============================================
// 20. NOTIFICATION DE TOUS LES ADMINISTRATEURS
// ============================================

test('all administrators receive technical alerts', function () {

    $first = monitoringAlertAdministrator('fr');

    $second = monitoringAlertAdministrator('en');

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $this->assertDatabaseCount(
        'notifications',
        2
    );

    foreach ([$first, $second] as $admin) {

        $this->assertDatabaseHas('notifications', [

            'notifiable_type' => $admin->getMorphClass(),

            'notifiable_id' => $admin->id,

        ]);
    }

});

// ============================================
// 21. EXCLUSION DES UTILISATEURS ORDINAIRES
// ============================================

test('regular customers never receive administrative alerts', function () {

    $admin = monitoringAlertAdministrator();

    $customer = User::factory()->create([

        'is_admin' => false,

    ]);

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $this->assertDatabaseHas('notifications', [

        'notifiable_id' => $admin->id,

    ]);

    $this->assertDatabaseMissing('notifications', [

        'notifiable_type' => $customer->getMorphClass(),

        'notifiable_id' => $customer->id,

    ]);

});

// ============================================
// 22. PROTECTION CONTRE LES ALERTES REPETITIVES
// ============================================

test('duplicate notifications are blocked during cooldown', function () {

    monitoringAlertAdministrator();

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    $service = app(ErrorAlertService::class);

    expect($service->notify($error))
        ->toBeTrue();

    expect($service->notify($error))
        ->toBeFalse();

    $this->assertDatabaseCount(
        'notifications',
        1
    );

    expect(
        Cache::has(
            'gestphar:error-alert:' . $error->reference
        )
    )->toBeTrue();

});

// ============================================
// 23. NOUVELLE ALERTE APRES EXPIRATION
// ============================================

test('notifications can be sent again after cooldown expires', function () {

    monitoringAlertAdministrator();

    Setting::set(
        'error_alert_cooldown_minutes',
        60
    );

    $this->freezeTime();

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    $service = app(ErrorAlertService::class);

    expect($service->notify($error))
        ->toBeTrue();

    $this->travel(30)->minutes();

    expect($service->notify($error))
        ->toBeFalse();

    $this->travel(31)->minutes();

    expect($service->notify($error))
        ->toBeTrue();

    $this->assertDatabaseCount(
        'notifications',
        2
    );

    $this->travelBack();

});

// ============================================
// 24. ISOLATION DES INCIDENTS
// ============================================

test('different incidents have independent alert cooldowns', function () {

    monitoringAlertAdministrator();

    $first = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    $second = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    $service = app(ErrorAlertService::class);

    expect($service->notify($first))
        ->toBeTrue();

    expect($service->notify($second))
        ->toBeTrue();

    expect($service->notify($first))
        ->toBeFalse();

    expect($service->notify($second))
        ->toBeFalse();

    $this->assertDatabaseCount(
        'notifications',
        2
    );

});

// ============================================
// 25. NOTIFICATION EN FRANCAIS
// ============================================

test('French administrators receive French notifications', function () {

    $admin = monitoringAlertAdministrator('fr');

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $notification = $admin->notifications()
        ->firstOrFail();

    expect($notification->data['title'])
        ->toBe('Incident technique critique');

    expect($notification->data['body'])
        ->toContain($error->reference);

    expect($notification->data['body'])
        ->toContain('Origine');

});

// ============================================
// 26. NOTIFICATION EN ANGLAIS
// ============================================

test('English administrators receive English notifications', function () {

    $admin = monitoringAlertAdministrator('en');

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $notification = $admin->notifications()
        ->firstOrFail();

    expect($notification->data['title'])
        ->toBe('Critical technical incident');

    expect($notification->data['body'])
        ->toContain($error->reference);

    expect($notification->data['body'])
        ->toContain('Source:');

});

// ============================================
// 27. INCIDENT RECURRENT
// ============================================

test('recurring errors receive the correct notification title', function () {

    $admin = monitoringAlertAdministrator('en');

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_ERROR,

        'occurrences' => 15,

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $notification = $admin->notifications()
        ->firstOrFail();

    expect($notification->data['title'])
        ->toBe('Recurring technical incident');

    expect($notification->data['body'])
        ->toContain('15');

});

// ============================================
// 28. CONFIDENTIALITE DES NOTIFICATIONS
// ============================================

test('technical notifications do not expose confidential error details', function () {

    $admin = monitoringAlertAdministrator();

    $error = monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'message' => 'FAKE_CONFIDENTIAL_MESSAGE',

        'file' => 'FAKE_PRIVATE_FILE_PATH',

        'metadata' => [

            'password' => 'FAKE_PASSWORD',

            'token' => 'FAKE_SECRET_TOKEN',

            'patient' => 'FAKE_PATIENT_DATA',

        ],

    ]);

    expect(
        app(ErrorAlertService::class)
            ->notify($error)
    )->toBeTrue();

    $notification = $admin->notifications()
        ->firstOrFail();

    $content = json_encode(
        $notification->data,
        JSON_THROW_ON_ERROR
    );

    expect($content)
        ->toContain($error->reference);

    expect($content)
        ->not->toContain('FAKE_CONFIDENTIAL_MESSAGE');

    expect($content)
        ->not->toContain('FAKE_PRIVATE_FILE_PATH');

    expect($content)
        ->not->toContain('FAKE_PASSWORD');

    expect($content)
        ->not->toContain('FAKE_SECRET_TOKEN');

    expect($content)
        ->not->toContain('FAKE_PATIENT_DATA');

});

// ============================================
// 29. ANALYSE AUTOMATIQUE DES INCIDENTS
// ============================================

test('automatic scanning only alerts eligible unresolved incidents', function () {

    monitoringAlertAdministrator();

    // Incident critique : eligible.

    monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'occurrences' => 1,

    ]);

    // Incident recurrent : eligible.

    monitoringAlertError([

        'occurrences' => 15,

    ]);

    // Incident en cours de traitement : eligible.

    monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'status' => ApplicationError::STATUS_INVESTIGATING,

    ]);

    // Incident sous le seuil : non eligible.

    monitoringAlertError([

        'occurrences' => 2,

    ]);

    // Incident resolu : non eligible.

    monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'status' => ApplicationError::STATUS_RESOLVED,

        'resolved_at' => now(),

    ]);

    // Incident ignore : non eligible.

    monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'status' => ApplicationError::STATUS_IGNORED,

    ]);

    $service = app(ErrorAlertService::class);

    expect($service->scan())
        ->toBe(3);

    $this->assertDatabaseCount(
        'notifications',
        3
    );

    expect($service->scan())
        ->toBe(0);

    $this->assertDatabaseCount(
        'notifications',
        3
    );

});

// ============================================
// 30. COMMANDE ARTISAN
// ============================================

test('the technical alerts artisan command works', function () {

    monitoringAlertAdministrator();

    monitoringAlertError([

        'level' => ApplicationError::LEVEL_CRITICAL,

    ]);

    $this->artisan('gestphar:errors-alerts')
        ->assertExitCode(0);

    $this->assertDatabaseCount(
        'notifications',
        1
    );

    $this->artisan('gestphar:errors-alerts')
        ->assertExitCode(0);

    $this->assertDatabaseCount(
        'notifications',
        1
    );

});