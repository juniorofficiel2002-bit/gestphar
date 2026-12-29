<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Protection des webhooks financiers
    |--------------------------------------------------------------------------
    */

    'webhook' => [

        'maximum_body_bytes' => 16384,

        'maximum_json_depth' => 16,

        'require_json' => true,

        'require_signature' => true,

        'require_https_in_production' => true,

        'signature_header' => env(
            'SIMPLYPAYE_WEBHOOK_SIGNATURE_HEADER'
        ),

    ],

    /*
    |--------------------------------------------------------------------------
    | Limitation des requetes
    |--------------------------------------------------------------------------
    */

    'rate_limits' => [

        'webhook_per_ip_per_minute' => 60,

        'webhook_global_per_minute' => 300,

    ],

    /*
    |--------------------------------------------------------------------------
    | Protection contre les repetitions
    |--------------------------------------------------------------------------
    */

    'replay' => [

        'lock_seconds' => 120,

        'completed_retention_seconds' => 86400,

        'cache_store' => env(
            'PAYMENT_SECURITY_CACHE_STORE',
            'database'
        ),

    ],

    /*
    |--------------------------------------------------------------------------
    | Verification financiere
    |--------------------------------------------------------------------------
    */

    'verification' => [

        'automatic_confirmation_enabled' => false,

        'require_provider_verification' => true,

        'require_merchant_match' => true,

        'require_amount_match' => true,

        'require_currency_match' => true,

        'require_transaction_match' => true,

        'allow_sandbox_commercial_confirmation' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Confidentialite
    |--------------------------------------------------------------------------
    */

    'logging' => [

        'log_raw_payload' => false,

        'log_signature' => false,

        'log_api_key' => false,

        'log_customer_phone' => false,

        'log_customer_email' => false,

    ],

];