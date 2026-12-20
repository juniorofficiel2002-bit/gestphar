<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/dashboard',
    'prefix' => '',
    'domain' => null,
    'middleware' => ['web'],
    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],
    'views' => true,

    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        // Features::updateProfileInformation(), // ❌ DÉSACTIVÉ (Nous utilisons notre propre route)
        Features::updatePasswords(),          // ✅ Gardé pour le mot de passe
    ],
];