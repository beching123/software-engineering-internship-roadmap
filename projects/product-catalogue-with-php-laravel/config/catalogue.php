<?php

return [

    /*
    | Symbol shown before every price. Change CATALOGUE_CURRENCY in .env
    | (e.g. "€", "£", "FCFA ") without touching any view.
    */
    'currency' => env('CATALOGUE_CURRENCY', '$'),

    /* How many products appear on one page of the shop / admin list. */
    'per_page' => 12,

    /*
    | The administrator account created by `php artisan db:seed`.
    | Set these in .env so no password is hard-coded in the source code.
    */
    /*
    | Anyone who can register becomes an administrator, so the "Create account" page
    | asks for this secret code. Set ADMIN_REGISTRATION_CODE in .env and share it only
    | with people you trust. Leave it EMPTY (the default) to switch registration off.
    */
    'registration_code' => env('ADMIN_REGISTRATION_CODE'),

    'admin' => [
        'username' => env('ADMIN_USERNAME', 'admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],
];
