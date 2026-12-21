<?php

return [

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // ============================================
    // SIMPLYPAYE
    // ============================================

    'simplypaye' => [

        'base_url' => env(
            'SIMPLYPAYE_BASE_URL',
            'https://api-simply-pay.net'
        ),

        'api_key' => env('SIMPLYPAYE_API_KEY'),

        'merchant_code' => env('SIMPLYPAYE_MERCHANT_CODE'),

        'mode' => env('SIMPLYPAYE_MODE', 'sandbox'),

        'webhook_secret' => env('SIMPLYPAYE_WEBHOOK_SECRET'),

        'promotions_verified' => env(
            'SIMPLYPAYE_PROMOTIONS_VERIFIED',
            false
        ),

    ],

    // ============================================
    // CLOUDFLARE R2 - STOCKAGE PRIVÉ
    // ============================================

    'r2' => [

        'key' => env('R2_ACCESS_KEY_ID'),

        'secret' => env('R2_SECRET_ACCESS_KEY'),

        'bucket' => env('R2_BUCKET'),

        'endpoint' => env('R2_ENDPOINT'),

    ],

];