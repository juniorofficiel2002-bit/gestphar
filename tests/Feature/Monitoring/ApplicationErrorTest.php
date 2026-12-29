<?php

use App\Models\ApplicationError;
use App\Models\Setting;
use App\Services\ApplicationErrorService;

// ============================================
// CONFIGURATION DES TESTS
// ============================================

beforeEach(function () {

    Setting::set('error_logging_enabled', true);

    Setting::set('error_logging_system_enabled', true);

    Setting::set('error_logging_minimum_level', 'error');

    Setting::set('error_reopen_resolved', true);

});

// ============================================
// DONNEES TECHNIQUES FICTIVES
// ============================================

function monitoringTestPayload(array $overrides = []): array
{
    return array_replace([

        'source' => 'system',

        'level' => 'error',

        'category' => 'diagnostic',

        'error_code' => 'AUTOMATED_TEST_ERROR',

        'title' => 'AUTOMATED_TEST_ERROR',

    ], $overrides);
}

// ============================================
// 01. ENREGISTREMENT DES INCIDENTS
// ============================================

test('a technical error can be recorded', function () {

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(monitoringTestPayload());

    expect($result['status'])
        ->toBe('recorded');

    expect($result['error'])
        ->toBeInstanceOf(ApplicationError::class);

    expect((int) $result['error']->occurrences)
        ->toBe(1);

    expect($result['error']->status)
        ->toBe('open');

    $this->assertDatabaseHas('application_errors', [

        'error_code' => 'AUTOMATED_TEST_ERROR',

        'source' => 'system',

        'occurrences' => 1,

    ]);

});

// ============================================
// 02. REGROUPEMENT DES INCIDENTS
// ============================================

test('identical errors are grouped together', function () {

    $service = app(ApplicationErrorService::class);

    $first = $service->recordWithResult(
        monitoringTestPayload()
    );

    $second = $service->recordWithResult(
        monitoringTestPayload()
    );

    expect($first['status'])
        ->toBe('recorded');

    expect($second['status'])
        ->toBe('recorded');

    expect($second['error']->id)
        ->toBe($first['error']->id);

    expect($second['error']->reference)
        ->toBe($first['error']->reference);

    expect((int) $second['error']->occurrences)
        ->toBe(2);

    $this->assertDatabaseCount(
        'application_errors',
        1
    );

});

// ============================================
// 03. FILTRAGE PAR GRAVITE
// ============================================

test('errors below the minimum severity are filtered', function () {

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(
            monitoringTestPayload([
                'level' => 'warning',
            ])
        );

    expect($result['status'])
        ->toBe('filtered');

    expect($result['reason'])
        ->toBe('BELOW_MINIMUM_LEVEL');

    expect($result['error'])
        ->toBeNull();

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 04. DESACTIVATION GENERALE
// ============================================

test('logging can be disabled from settings', function () {

    Setting::set(
        'error_logging_enabled',
        false
    );

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(monitoringTestPayload());

    expect($result['status'])
        ->toBe('filtered');

    expect($result['reason'])
        ->toBe('LOGGING_DISABLED');

    expect($result['error'])
        ->toBeNull();

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 05. DESACTIVATION PAR SOURCE
// ============================================

test('logging can be disabled for a specific source', function () {

    Setting::set(
        'error_logging_system_enabled',
        false
    );

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(monitoringTestPayload());

    expect($result['status'])
        ->toBe('filtered');

    expect($result['reason'])
        ->toBe('SOURCE_DISABLED');

    expect($result['error'])
        ->toBeNull();

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 06. REOUVERTURE AUTOMATIQUE
// ============================================

test('resolved errors reopen when they occur again', function () {

    $service = app(ApplicationErrorService::class);

    $first = $service->recordWithResult(
        monitoringTestPayload()
    );

    expect($first['status'])
        ->toBe('recorded');

    $first['error']->forceFill([

        'status' => 'resolved',

        'resolved_at' => now(),

        'resolution_notes' => 'Automated test',

    ])->save();

    $second = $service->recordWithResult(
        monitoringTestPayload()
    );

    expect($second['status'])
        ->toBe('recorded');

    expect($second['error']->status)
        ->toBe('open');

    expect($second['error']->resolved_at)
        ->toBeNull();

    expect($second['error']->resolved_by)
        ->toBeNull();

    expect($second['error']->resolution_notes)
        ->toBeNull();

    expect((int) $second['error']->occurrences)
        ->toBe(2);

});

// ============================================
// 07. REOUVERTURE DESACTIVEE
// ============================================

test('resolved errors remain resolved when reopening is disabled', function () {

    Setting::set(
        'error_reopen_resolved',
        false
    );

    $service = app(ApplicationErrorService::class);

    $first = $service->recordWithResult(
        monitoringTestPayload()
    );

    expect($first['status'])
        ->toBe('recorded');

    $first['error']->forceFill([

        'status' => 'resolved',

        'resolved_at' => now(),

    ])->save();

    $second = $service->recordWithResult(
        monitoringTestPayload()
    );

    expect($second['status'])
        ->toBe('recorded');

    expect($second['error']->status)
        ->toBe('resolved');

    expect($second['error']->resolved_at)
        ->not->toBeNull();

    expect((int) $second['error']->occurrences)
        ->toBe(2);

});

// ============================================
// 08. CONFIDENTIALITE DES MESSAGES
// ============================================

test('raw error messages are not stored', function () {

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(
            monitoringTestPayload([

                'message' => 'FAKE_CONFIDENTIAL_VALUE',

            ])
        );

    expect($result['status'])
        ->toBe('recorded');

    expect($result['error']->message)
        ->toBeNull();

    expect($result['error']->refresh()->message)
        ->toBeNull();

});

// ============================================
// 09. FILTRAGE DES METADONNEES
// ============================================

test('only approved technical metadata is stored', function () {

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(
            monitoringTestPayload([

                'metadata' => [

                    'database_available' => true,

                    'storage_available' => true,

                    'network_available' => false,

                    'backup_success' => false,

                    'sync_success' => true,

                    'retry_count' => 2,

                    'duration_ms' => 1250,

                    'password' => 'FAKE_PASSWORD',

                    'license_key' => 'FAKE_LICENSE',

                    'patient' => 'FAKE_PATIENT',

                    'secret' => 'FAKE_SECRET',

                ],

            ])
        );

    expect($result['status'])
        ->toBe('recorded');

    $metadata = $result['error']
        ->refresh()
        ->metadata;

    expect($metadata['database_available'])
        ->toBeTrue();

    expect($metadata['storage_available'])
        ->toBeTrue();

    expect($metadata['network_available'])
        ->toBeFalse();

    expect($metadata['backup_success'])
        ->toBeFalse();

    expect($metadata['sync_success'])
        ->toBeTrue();

    expect((int) $metadata['retry_count'])
        ->toBe(2);

    expect((int) $metadata['duration_ms'])
        ->toBe(1250);

    expect(array_key_exists('password', $metadata))
        ->toBeFalse();

    expect(array_key_exists('license_key', $metadata))
        ->toBeFalse();

    expect(array_key_exists('patient', $metadata))
        ->toBeFalse();

    expect(array_key_exists('secret', $metadata))
        ->toBeFalse();

});

// ============================================
// 10. CAPTURE AUTOMATIQUE DES EXCEPTIONS
// ============================================

test('reported Laravel exceptions are collected automatically', function () {

    report(new RuntimeException(
        'AUTOMATED_EXCEPTION_TEST'
    ));

    $this->assertDatabaseHas('application_errors', [

        'category' => 'exception',

        'exception_class' => RuntimeException::class,

        'message' => null,

    ]);

});

// ============================================
// 11. REFUS DES SOURCES INVALIDES
// ============================================

test('invalid error sources are rejected', function () {

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(
            monitoringTestPayload([

                'source' => 'invalid_source',

            ])
        );

    expect($result['status'])
        ->toBe('failed');

    expect($result['reason'])
        ->toBe('INVALID_SOURCE');

    expect($result['error'])
        ->toBeNull();

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 12. REFUS DES NIVEAUX INVALIDES
// ============================================

test('invalid severity levels are rejected', function () {

    $result = app(ApplicationErrorService::class)
        ->recordWithResult(
            monitoringTestPayload([

                'level' => 'invalid_level',

            ])
        );

    expect($result['status'])
        ->toBe('failed');

    expect($result['reason'])
        ->toBe('INVALID_LEVEL');

    expect($result['error'])
        ->toBeNull();

    $this->assertDatabaseCount(
        'application_errors',
        0
    );

});

// ============================================
// 13. SEPARATION DES INCIDENTS DIFFERENTS
// ============================================

test('different technical errors are stored separately', function () {

    $service = app(ApplicationErrorService::class);

    $first = $service->recordWithResult(
        monitoringTestPayload([

            'error_code' => 'AUTOMATED_TEST_FIRST',

            'title' => 'AUTOMATED_TEST_FIRST',

        ])
    );

    $second = $service->recordWithResult(
        monitoringTestPayload([

            'error_code' => 'AUTOMATED_TEST_SECOND',

            'title' => 'AUTOMATED_TEST_SECOND',

        ])
    );

    expect($first['status'])
        ->toBe('recorded');

    expect($second['status'])
        ->toBe('recorded');

    expect($first['error']->id)
        ->not->toBe($second['error']->id);

    expect($first['error']->fingerprint)
        ->not->toBe($second['error']->fingerprint);

    $this->assertDatabaseCount(
        'application_errors',
        2
    );

});

// ============================================
// 14. COMPATIBILITE DU SERVICE RECORD
// ============================================

test('the legacy record method remains compatible', function () {

    $error = app(ApplicationErrorService::class)
        ->record(monitoringTestPayload());

    expect($error)
        ->toBeInstanceOf(ApplicationError::class);

    expect($error->status)
        ->toBe('open');

    expect((int) $error->occurrences)
        ->toBe(1);

});