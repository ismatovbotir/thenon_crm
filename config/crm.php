<?php

return [

    /*
    | Minutes before a location's cutoff when a reminder is sent if nothing was ordered (0 disables).
    */
    'reminder_minutes' => (int) env('CRM_REMINDER_MINUTES', 30),

    'support_phone' => env('CRM_SUPPORT_PHONE', '+998 95 144 94 00'),

    /*
    |--------------------------------------------------------------------------
    | Main administrator
    |--------------------------------------------------------------------------
    |
    | Credentials used by `php artisan crm:create-admin` to create the main
    | administrator (user id 1). When that user already exists, the command
    | only replaces its password.
    |
    */

    'admin' => [
        'name' => env('CRM_ADMIN_NAME', 'Admin'),
        'email' => env('CRM_ADMIN_EMAIL'),
        'password' => env('CRM_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo login helper
    |--------------------------------------------------------------------------
    |
    | When enabled, the CRM login page lists the seeded demo accounts so they
    | can be used with one click. Keep this disabled outside local development.
    |
    */

    'demo_login' => (bool) env('CRM_DEMO_LOGIN', false),

    /*
    |--------------------------------------------------------------------------
    | Seeded account password
    |--------------------------------------------------------------------------
    */

    'seed_password' => env('CRM_SEED_PASSWORD', 'password'),

    'demo_users' => [
        ['name' => 'Admin', 'email' => 'admin@thenon.uz', 'role' => 'admin'],
        ['name' => 'Operator', 'email' => 'operator@thenon.uz', 'role' => 'operator'],
    ],

];
