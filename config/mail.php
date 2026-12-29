<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Transport de messagerie par defaut
    |--------------------------------------------------------------------------
    */

    'default' => env('MAIL_MAILER', 'smtp'),

    /*
    |--------------------------------------------------------------------------
    | Configuration des transports
    |--------------------------------------------------------------------------
    */

    'mailers' => [

        // ============================================
        // SMTP SECURISE
        // ============================================

        'smtp' => [

            'transport' => 'smtp',

            'scheme' => env(
                'MAIL_SCHEME',
                'smtp'
            ),

            // Empecher une URL SMTP alternative
            // de remplacer les parametres de securite.

            'url' => null,

            'host' => env(
                'MAIL_HOST',
                '127.0.0.1'
            ),

            'port' => (int) env(
                'MAIL_PORT',
                587
            ),

            'username' => env(
                'MAIL_USERNAME'
            ),

            'password' => env(
                'MAIL_PASSWORD'
            ),

            // ====================================
            // SECURITE TLS
            // ====================================

            'auto_tls' => true,

            'require_tls' => true,

            'verify_peer' => true,

            // ====================================
            // DELAI MAXIMAL SMTP
            // ====================================

            'timeout' => (int) env(
                'MAIL_TIMEOUT',
                30
            ),

            // ====================================
            // IDENTIFICATION DU SERVEUR
            // ====================================

            'local_domain' => env(

                'MAIL_EHLO_DOMAIN',

                parse_url(

                    (string) env(
                        'APP_URL',
                        'http://localhost'
                    ),

                    PHP_URL_HOST

                )

            ),

        ],

        // ============================================
        // AMAZON SES
        // ============================================

        'ses' => [

            'transport' => 'ses',

        ],

        // ============================================
        // POSTMARK
        // ============================================

        'postmark' => [

            'transport' => 'postmark',

        ],

        // ============================================
        // RESEND
        // ============================================

        'resend' => [

            'transport' => 'resend',

        ],

        // ============================================
        // SENDMAIL
        // ============================================

        'sendmail' => [

            'transport' => 'sendmail',

            'path' => env(

                'MAIL_SENDMAIL_PATH',

                '/usr/sbin/sendmail -bs -i'

            ),

        ],

        // ============================================
        // ARRAY - TESTS ISOLES UNIQUEMENT
        // ============================================

        'array' => [

            'transport' => 'array',

        ],

        // ============================================
        // FAILOVER
        // ============================================

        /*
         * Aucun transport log ne doit etre utilise.
         *
         * Les echecs commerciaux seront traites
         * par le registre des notifications.
         */

        'failover' => [

            'transport' => 'failover',

            'mailers' => [

                'smtp',

            ],

            'retry_after' => 60,

        ],

        // ============================================
        // ROUND ROBIN
        // ============================================

        'roundrobin' => [

            'transport' => 'roundrobin',

            'mailers' => [

                'ses',

                'postmark',

            ],

            'retry_after' => 60,

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Identite de l'expediteur
    |--------------------------------------------------------------------------
    */

    'from' => [

        'address' => env(
            'MAIL_FROM_ADDRESS'
        ),

        'name' => env(
            'MAIL_FROM_NAME',
            'GESTPHAR'
        ),

    ],

];