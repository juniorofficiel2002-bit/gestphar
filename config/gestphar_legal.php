<?php

return [

    'types' => [
        'privacy' => [
            'fr' => 'Politique de confidentialite',
            'en' => 'Privacy policy',
        ],

        'cookies' => [
            'fr' => 'Politique relative aux cookies',
            'en' => 'Cookie policy',
        ],

        'terms' => [
            'fr' => 'Conditions generales d utilisation',
            'en' => 'Terms of use',
        ],

        'sales' => [
            'fr' => 'Conditions generales de vente',
            'en' => 'Terms of sale',
        ],

        'licenses' => [
            'fr' => 'Conditions de licence',
            'en' => 'License terms',
        ],

        'refunds' => [
            'fr' => 'Politique de remboursement',
            'en' => 'Refund policy',
        ],

        'legal' => [
            'fr' => 'Mentions legales',
            'en' => 'Legal notice',
        ],
    ],

    'required' => [
        'registration' => ['terms'],
        'checkout' => ['sales', 'licenses', 'refunds'],
    ],

    'preference_duration_days' => 180,

];