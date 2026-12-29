<?php

return [

    /*
    |--------------------------------------------------------------------------
    | GESTPHAR - LIVRAISON COMMERCIALE
    |--------------------------------------------------------------------------
    */

    'enabled' => env(
        'COMMERCIAL_DELIVERY_ENABLED',
        false
    ),

    'production_only' => true,

    /*
    |--------------------------------------------------------------------------
    | OPERATIONS COMMERCIALES
    |--------------------------------------------------------------------------
    */

    'license_generation_enabled' => true,

    'loyalty_reward_enabled' => true,

    'notification_registration_enabled' => true,

    /*
    |--------------------------------------------------------------------------
    | RECUPERATION AUTOMATIQUE
    |--------------------------------------------------------------------------
    */

    'recovery_enabled' => env(
        'COMMERCIAL_DELIVERY_RECOVERY_ENABLED',
        false
    ),

    'scheduler_enabled' => env(
        'COMMERCIAL_DELIVERY_SCHEDULER_ENABLED',
        false
    ),

    'processing_timeout_seconds' => 300,

    'default_batch_size' => 50,

    'maximum_batch_size' => 200,

    'maximum_attempts' => 5,

    'retry_delays_seconds' => [

        1 => 60,

        2 => 300,

        3 => 900,

        4 => 3600,

    ],

    /*
    |--------------------------------------------------------------------------
    | SECURITE FINANCIERE
    |--------------------------------------------------------------------------
    */

    'require_recorded_confirmation' => true,

    'require_paid_order' => true,

    'allow_unverified_historical_orders' => false,

    'allow_duplicate_licenses' => false,

    'allow_duplicate_loyalty_rewards' => false,

    'allow_duplicate_notifications' => false,

    'automatic_payment_initiation' => false,

    'automatic_payment_confirmation' => false,

    'direct_email_sending' => false,

];