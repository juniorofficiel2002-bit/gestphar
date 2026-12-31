<?php

return [

    // ============================================
    // POSTMARK
    // ============================================

    'postmark' => [

        'key' => env('POSTMARK_API_KEY'),

    ],

    // ============================================
    // RESEND
    // ============================================

    'resend' => [

        'key' => env('RESEND_API_KEY'),

    ],

    // ============================================
    // AMAZON SES
    // ============================================

    'ses' => [

        'key' => env('AWS_ACCESS_KEY_ID'),

        'secret' => env('AWS_SECRET_ACCESS_KEY'),

        'region' => env(
            'AWS_DEFAULT_REGION',
            'us-east-1'
        ),

    ],

    // ============================================
    // SLACK
    // ============================================

    'slack' => [

        'notifications' => [

            'bot_user_oauth_token' =>
                env('SLACK_BOT_USER_OAUTH_TOKEN'),

            'channel' =>
                env('SLACK_BOT_USER_DEFAULT_CHANNEL'),

        ],

    ],

    // ============================================
    // SIMPLYPAYE
    // ============================================

    'simplypaye' => [
        'webhook_url' => env('SIMPLYPAYE_WEBHOOK_URL', 'https://gestphar-production-cd16xq.laravel.cloud/api/webhook/simplypaye'),

        'base_url' => env(
            'SIMPLYPAYE_BASE_URL',
            'https://api-simply-pay.net'
        ),

        'api_key' =>
            env('SIMPLYPAYE_API_KEY'),

        'merchant_code' =>
            env('SIMPLYPAYE_MERCHANT_CODE'),

        'webhook_secret' =>
            env('SIMPLYPAYE_WEBHOOK_SECRET'),

        'mode' => env(
            'SIMPLYPAYE_MODE',
            'sandbox'
        ),

        'promotions_verified' => env(
            'SIMPLYPAYE_PROMOTIONS_VERIFIED',
            false
        ),

        'connect_timeout' => (int) env(
            'SIMPLYPAYE_CONNECT_TIMEOUT',
            10
        ),

        'timeout' => (int) env(
            'SIMPLYPAYE_TIMEOUT',
            30
        ),

        'webhook_max_bytes' => 65536,

        'mobile_money_enabled' => env(
            'SIMPLYPAYE_MOBILE_MONEY_ENABLED',
            true
        ),

        'card_enabled' => env(
            'SIMPLYPAYE_CARD_ENABLED',
            false
        ),

        'supported_currencies' => [

            'CDF',

            'USD',

        ],

        'endpoints' => [

            'mobile_money_production' =>
                '/api/simply-production',

            'mobile_money_sandbox' =>
                '/api/simply-sandbox',

            'card_production' =>
                '/api/simply-production-card',

            'check_status' =>
                '/api/checkstatus-ordernumber',

        ],

    ],

    // ============================================
    // CLOUDFLARE R2 - STOCKAGE PRIVE
    // ============================================

    'r2' => [

        'key' =>
            env('R2_ACCESS_KEY_ID'),

        'secret' =>
            env('R2_SECRET_ACCESS_KEY'),

        'bucket' =>
            env('R2_BUCKET'),

        'endpoint' =>
            env('R2_ENDPOINT'),

    ],

];