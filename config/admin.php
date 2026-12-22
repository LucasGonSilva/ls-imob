<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Primeiro administrador
    |--------------------------------------------------------------------------
    |
    | Usado apenas pelo seeder. A senha é gravada com o hash do Laravel.
    |
    */

    'name' => env('ADMIN_NAME', 'Administrador'),

    'email' => env('ADMIN_EMAIL'),

    'password' => env('ADMIN_PASSWORD'),

];
