<?php

return [

    /*
    |--------------------------------------------------------------------------
    | GESTPHAR - RECUPERATION FINANCIERE
    |--------------------------------------------------------------------------
    */

    'enabled' => env(
        'PAYMENT_RECOVERY_ENABLED',
        false
    ),

    'production_only' => true,

    /*
    |--------------------------------------------------------------------------
    | DELAIS DE RECUPERATION
    |--------------------------------------------------------------------------
    */

    'processing_timeout_seconds' => 300,

    'default_batch_size' => 50,

    'maximum_batch_size' => 200,

    /*
    |--------------------------------------------------------------------------
    | PROTECTIONS FINANCIERES
    |--------------------------------------------------------------------------
    */

    'automatic_debit_retry' => false,

    'automatic_payment_confirmation' => false,

    'release_uncertain_promotions' => false,

    'require_provider_verification' => true,

    'missing_provider_number_requires_review' => true,

    'uncertain_payment_requires_review' => true,

    /*
    |--------------------------------------------------------------------------
    | PLANIFICATION
    |--------------------------------------------------------------------------
    */

    'scheduler_enabled' => env(
        'PAYMENT_RECOVERY_SCHEDULER_ENABLED',
        false
    ),

];