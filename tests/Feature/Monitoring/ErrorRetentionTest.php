<?php

use App\Models\ApplicationError;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\ErrorRetentionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// ============================================
// CONFIGURATION DES TESTS
// ============================================

beforeEach(function () {

    Setting::set('error_retention_enabled', true);

    Setting::set('error_retention_days', 90);

    Setting::set('error_logging_enabled', true);

    Setting::set('error_logging_system_enabled', true);

    Setting::set('error_alerts_enabled', false);

});

// ============================================
// CREATION DES INCIDENTS FICTIFS
// ============================================

function monitoringRetentionError(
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

            'error_code' => 'AUTOMATED_RETENTION_TEST',

            'title' => 'Automated retention test',

            'environment' => 'testing',

            'application_version' => '5.0.1',

            'occurrences' => 5,

            'status' => ApplicationError::STATUS_RESOLVED,

            'first_seen_at' => now()->subDays(150),

            'last_seen_at' => now()->subDays(120),

            'resolved_at' => now()->subDays(110),

            'resolution_notes' => 'Automated test',

            'metadata' => [],

        ], $overrides)

    );
}

// ============================================
// 01. DISPONIBILITE DU SERVICE
// ============================================

test('the retention service is available', function () {

    expect(
        app(ErrorRetentionService::class)
            ->isAvailable()
    )->toBeTrue();

});

// ============================================
// 02. ACTIVATION DE LA PURGE
// ============================================

test('automatic retention can be enabled', function () {

    expect(
        app(ErrorRetentionService::class)
            ->isEnabled()
    )->toBeTrue();

});

// ============================================
// 03. DESACTIVATION DE LA PURGE
// ============================================

test('automatic retention can be disabled', function () {

    Setting::set('error_retention_enabled', false);

    expect(
        app(ErrorRetentionService::class)
            ->isEnabled()
    )->toBeFalse();

});

// ============================================
// 04. DUREE CONFIGURABLE
// ============================================

test('retention duration follows administrative settings', function () {

    Setting::set('error_retention_days', 180);

    expect(
        app(ErrorRetentionService::class)
            ->retentionDays()
    )->toBe(180);

});

// ============================================
// 05. DUREE PAR DEFAUT
// ============================================

test('retention defaults to ninety days', function () {

    Setting::query()
        ->where('key', 'error_retention_days')
        ->delete();

    expect(
        app(ErrorRetentionService::class)
            ->retentionDays()
    )->toBe(90);

});

// ============================================
// 06. DUREE MINIMALE
// ============================================

test('retention cannot be lower than one day', function () {

    Setting::set('error_retention_days', 0);

    expect(
        app(ErrorRetentionService::class)
            ->retentionDays()
    )->toBe(1);

});

// ============================================
// 07. DUREE MAXIMALE
// ============================================

test('retention duration has a maximum limit', function () {

    Setting::set('error_retention_days', 10000);

    expect(
        app(ErrorRetentionService::class)
            ->retentionDays()
    )->toBe(3650);

});

// ============================================
// 08. CALCUL DE LA DATE LIMITE
// ============================================

test('retention preview calculates the correct cutoff', function () {

    $this->freezeTime();

    $preview = app(ErrorRetentionService::class)
        ->preview();

    expect($preview['available'])
        ->toBeTrue();

    expect($preview['enabled'])
        ->toBeTrue();

    expect($preview['retention_days'])
        ->toBe(90);

    expect($preview['cutoff'])
        ->toBe(
            now()->subDays(90)->toIso8601String()
        );

});

// ============================================
// 09. SIMULATION SANS INCIDENT
// ============================================

test('retention preview works without incidents', function () {

    $preview = app(ErrorRetentionService::class)
        ->preview();

    expect($preview['eligible_errors'])
        ->toBe(0);

    expect($preview['eligible_occurrences'])
        ->toBe(0);

});

// ============================================
// 10. COMPTABILISATION DES INCIDENTS
// ============================================

test('retention preview counts eligible incidents', function () {

    monitoringRetentionError();

    monitoringRetentionError();

    monitoringRetentionError();

    $preview = app(ErrorRetentionService::class)
        ->preview();

    expect($preview['eligible_errors'])
        ->toBe(3);

    expect($preview['eligible_occurrences'])
        ->toBe(15);

});

// ============================================
// 11. SIMULATION SANS SUPPRESSION
// ============================================

test('retention preview never deletes incidents', function () {

    $error = monitoringRetentionError();

    app(ErrorRetentionService::class)
        ->preview();

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

    $this->assertDatabaseMissing('audit_logs', [

        'action' => 'application_errors.purged',

    ]);

});

// ============================================
// 12. SIMULATION AVEC PURGE DESACTIVEE
// ============================================

test('retention preview remains available when purge is disabled', function () {

    Setting::set('error_retention_enabled', false);

    monitoringRetentionError();

    $preview = app(ErrorRetentionService::class)
        ->preview();

    expect($preview['available'])
        ->toBeTrue();

    expect($preview['enabled'])
        ->toBeFalse();

    expect($preview['eligible_errors'])
        ->toBe(1);

    $this->assertDatabaseCount(
        'application_errors',
        1
    );

});

// ============================================
// 13. REFUS DE PURGE DESACTIVEE
// ============================================

test('disabled retention prevents deletion', function () {

    Setting::set('error_retention_enabled', false);

    $error = monitoringRetentionError();

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['executed'])
        ->toBeFalse();

    expect($result['reason'])
        ->toBe('RETENTION_DISABLED');

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 14. SUPPRESSION DES INCIDENTS RESOLUS
// ============================================

test('old resolved incidents are deleted', function () {

    $error = monitoringRetentionError();

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['executed'])
        ->toBeTrue();

    expect($result['deleted_errors'])
        ->toBe(1);

    expect($result['deleted_occurrences'])
        ->toBe(5);

    $this->assertDatabaseMissing('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 15. SUPPRESSION DES INCIDENTS IGNORES
// ============================================

test('old ignored incidents are deleted', function () {

    $error = monitoringRetentionError([

        'status' => ApplicationError::STATUS_IGNORED,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['deleted_errors'])
        ->toBe(1);

    $this->assertDatabaseMissing('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 16. PROTECTION DES INCIDENTS RECENTS
// ============================================

test('recent incidents are preserved', function () {

    $error = monitoringRetentionError([

        'first_seen_at' => now()->subDays(30),

        'last_seen_at' => now()->subDays(20),

        'resolved_at' => now()->subDays(10),

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 17. PROTECTION DES INCIDENTS OUVERTS
// ============================================

test('old open incidents are never deleted', function () {

    $error = monitoringRetentionError([

        'status' => ApplicationError::STATUS_OPEN,

        'resolved_at' => null,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 18. PROTECTION DES INCIDENTS EN COURS
// ============================================

test('investigating incidents are never deleted', function () {

    $error = monitoringRetentionError([

        'status' =>
            ApplicationError::STATUS_INVESTIGATING,

        'resolved_at' => null,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 19. PROTECTION DES INCIDENTS CRITIQUES
// ============================================

test('unresolved critical incidents are preserved', function () {

    $error = monitoringRetentionError([

        'level' => ApplicationError::LEVEL_CRITICAL,

        'status' => ApplicationError::STATUS_OPEN,

        'occurrences' => 10000,

        'resolved_at' => null,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 20. PROTECTION SANS DATE DE RESOLUTION
// ============================================

test('resolved incidents without resolution dates are preserved', function () {

    $error = monitoringRetentionError([

        'resolved_at' => null,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 21. PROTECTION DES INCIDENTS IGNORES
// SANS DATE DE RESOLUTION
// ============================================

test('ignored incidents without resolution dates are preserved', function () {

    $error = monitoringRetentionError([

        'status' => ApplicationError::STATUS_IGNORED,

        'resolved_at' => null,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 22. PROTECTION DES RESOLUTIONS RECENTES
// ============================================

test('recently resolved incidents are preserved', function () {

    $error = monitoringRetentionError([

        'last_seen_at' => now()->subDays(150),

        'resolved_at' => now()->subDays(5),

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 23. PROTECTION DES OCCURRENCES RECENTES
// ============================================

test('incidents with recent occurrences are preserved', function () {

    $error = monitoringRetentionError([

        'last_seen_at' => now()->subDays(2),

        'resolved_at' => now()->subDays(120),

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 24. LIMITE EXACTE DE CONSERVATION
// ============================================

test('incidents at the exact retention cutoff are eligible', function () {

    $this->freezeSecond();

    $error = monitoringRetentionError([

        'last_seen_at' => now()->subDays(90),

        'resolved_at' => now()->subDays(90),

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['deleted_errors'])
        ->toBe(1);

    $this->assertDatabaseMissing('application_errors', [

        'id' => $error->id,

    ]);

});

// ============================================
// 25. CONSERVATION CONFIGURABLE
// ============================================

test('changing retention duration changes eligibility', function () {

    monitoringRetentionError();

    $service = app(ErrorRetentionService::class);

    Setting::set('error_retention_days', 180);

    expect(
        $service->preview()['eligible_errors']
    )->toBe(0);

    Setting::set('error_retention_days', 30);

    expect(
        $service->preview()['eligible_errors']
    )->toBe(1);

});

// ============================================
// 26. COMPTABILISATION DES SUPPRESSIONS
// ============================================

test('purge returns accurate deletion statistics', function () {

    monitoringRetentionError([

        'occurrences' => 10,

    ]);

    monitoringRetentionError([

        'occurrences' => 20,

    ]);

    monitoringRetentionError([

        'occurrences' => 30,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['executed'])
        ->toBeTrue();

    expect($result['deleted_errors'])
        ->toBe(3);

    expect($result['deleted_occurrences'])
        ->toBe(60);

    expect($result['retention_days'])
        ->toBe(90);

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 27. JOURNALISATION ADMINISTRATIVE
// ============================================

test('purge creates an administrative audit record', function () {

    monitoringRetentionError([

        'occurrences' => 15,

    ]);

    app(ErrorRetentionService::class)
        ->purge();

    $this->assertDatabaseHas('audit_logs', [

        'action' => 'application_errors.purged',

        'subject_type' => 'ApplicationError',

        'user_id' => null,

        'subject_id' => null,

    ]);

    $audit = AuditLog::query()

        ->where(
            'action',
            'application_errors.purged'
        )

        ->firstOrFail();

    expect($audit->metadata['deleted_errors'])
        ->toBe(1);

    expect($audit->metadata['deleted_occurrences'])
        ->toBe(15);

    expect($audit->metadata['retention_days'])
        ->toBe(90);

    expect($audit->metadata['source'])
        ->toBe('scheduled_maintenance');

});

// ============================================
// 28. CONFIDENTIALITE DU JOURNAL
// ============================================

test('purge audit records never expose confidential incident data', function () {

    monitoringRetentionError([

        'message' => 'FAKE_CONFIDENTIAL_MESSAGE',

        'file' => 'FAKE_PRIVATE_FILE_PATH',

        'metadata' => [

            'password' => 'FAKE_PASSWORD',

            'token' => 'FAKE_SECRET_TOKEN',

            'patient' => 'FAKE_PATIENT_DATA',

        ],

    ]);

    app(ErrorRetentionService::class)
        ->purge();

    $audit = AuditLog::query()

        ->where(
            'action',
            'application_errors.purged'
        )

        ->firstOrFail();

    $content = $audit->toJson();

    foreach ([

        'FAKE_CONFIDENTIAL_MESSAGE',

        'FAKE_PRIVATE_FILE_PATH',

        'FAKE_PASSWORD',

        'FAKE_SECRET_TOKEN',

        'FAKE_PATIENT_DATA',

    ] as $secret) {

        expect($content)
            ->not->toContain($secret);
    }

});

// ============================================
// 29. PURGE SANS INCIDENT
// ============================================

test('purge works when no incidents are eligible', function () {

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['executed'])
        ->toBeTrue();

    expect($result['deleted_errors'])
        ->toBe(0);

    expect($result['deleted_occurrences'])
        ->toBe(0);

    $this->assertDatabaseMissing('audit_logs', [

        'action' => 'application_errors.purged',

    ]);

});

// ============================================
// 30. EXECUTION REPETEE
// ============================================

test('repeated purges do not duplicate deletion records', function () {

    monitoringRetentionError();

    $service = app(ErrorRetentionService::class);

    $first = $service->purge();

    $second = $service->purge();

    expect($first['deleted_errors'])
        ->toBe(1);

    expect($second['deleted_errors'])
        ->toBe(0);

    expect(

        AuditLog::query()

            ->where(
                'action',
                'application_errors.purged'
            )

            ->count()

    )->toBe(1);

});

// ============================================
// 31. TRAITEMENT PAR LOTS
// ============================================

test('large retention operations are processed in batches', function () {

    foreach (range(1, 205) as $index) {

        monitoringRetentionError([

            'occurrences' => 2,

        ]);
    }

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['deleted_errors'])
        ->toBe(205);

    expect($result['deleted_occurrences'])
        ->toBe(410);

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

    $audits = AuditLog::query()

        ->where(
            'action',
            'application_errors.purged'
        )

        ->get();

    expect($audits->count())
        ->toBe(3);

    expect(

        $audits->sum(
            fn ($audit) =>
                $audit->metadata['deleted_errors']
        )

    )->toBe(205);

    expect(

        $audits->sum(
            fn ($audit) =>
                $audit->metadata['deleted_occurrences']
        )

    )->toBe(410);

});

// ============================================
// 32. COMMANDE ARTISAN EN SIMULATION
// ============================================

test('the artisan purge command defaults to simulation', function () {

    $error = monitoringRetentionError();

    $this->artisan('gestphar:errors-purge')
        ->assertExitCode(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

    $this->assertDatabaseMissing('audit_logs', [

        'action' => 'application_errors.purged',

    ]);

});

// ============================================
// 33. COMMANDE ARTISAN EN EXECUTION
// ============================================

test('the artisan purge command deletes eligible incidents when authorized', function () {

    $error = monitoringRetentionError();

    $this->artisan(
        'gestphar:errors-purge',
        ['--execute' => true]
    )->assertExitCode(0);

    $this->assertDatabaseMissing('application_errors', [

        'id' => $error->id,

    ]);

    $this->assertDatabaseHas('audit_logs', [

        'action' => 'application_errors.purged',

    ]);

});

// ============================================
// 34. COMMANDE ARTISAN NON AUTORISEE
// ============================================

test('the artisan purge command respects disabled retention', function () {

    Setting::set('error_retention_enabled', false);

    $error = monitoringRetentionError();

    $this->artisan(
        'gestphar:errors-purge',
        ['--execute' => true]
    )->assertExitCode(0);

    $this->assertDatabaseHas('application_errors', [

        'id' => $error->id,

    ]);

    $this->assertDatabaseMissing('audit_logs', [

        'action' => 'application_errors.purged',

    ]);

});

// ============================================
// 35. PROTECTION DES DONNEES NON ELIGIBLES
// ============================================

test('retention only deletes eligible incidents in a mixed dataset', function () {

    $resolved = monitoringRetentionError();

    $ignored = monitoringRetentionError([

        'status' => ApplicationError::STATUS_IGNORED,

    ]);

    $open = monitoringRetentionError([

        'status' => ApplicationError::STATUS_OPEN,

        'resolved_at' => null,

    ]);

    $investigating = monitoringRetentionError([

        'status' =>
            ApplicationError::STATUS_INVESTIGATING,

        'resolved_at' => null,

    ]);

    $recent = monitoringRetentionError([

        'first_seen_at' => now()->subDays(20),

        'last_seen_at' => now()->subDays(10),

        'resolved_at' => now()->subDays(5),

    ]);

    $withoutResolution = monitoringRetentionError([

        'resolved_at' => null,

    ]);

    $result = app(ErrorRetentionService::class)
        ->purge();

    expect($result['success'])
        ->toBeTrue();

    expect($result['deleted_errors'])
        ->toBe(2);

    expect($result['deleted_occurrences'])
        ->toBe(10);

    foreach ([$resolved, $ignored] as $error) {

        $this->assertDatabaseMissing(
            'application_errors',
            ['id' => $error->id]
        );
    }

    foreach ([

        $open,

        $investigating,

        $recent,

        $withoutResolution,

    ] as $error) {

        $this->assertDatabaseHas(
            'application_errors',
            ['id' => $error->id]
        );
    }

    $this->assertDatabaseCount(
        'application_errors',
        4
    );

});