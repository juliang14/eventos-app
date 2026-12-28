<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | Dirección pública de la app, sin barra final. Con ella se arman los
    | enlaces de las invitaciones (también los que salen desde la cola).
    | Local: http://127.0.0.1:8000 · Servidor: https://eventos.devjgomez.com
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Prefijo de rutas
    |--------------------------------------------------------------------------
    |
    | Vacío cuando la app tiene su propio dominio o subdominio. Solo se llena
    | si se sirve dentro de una carpeta (por ejemplo "eventos-app").
    |
    */

    'route_prefix' => trim((string) env('APP_ROUTE_PREFIX', ''), '/'),

    /*
    |--------------------------------------------------------------------------
    | Registro público de usuarios
    |--------------------------------------------------------------------------
    |
    | Apagado por defecto: el administrador se crea con "php artisan admin:crear".
    |
    */

    'allow_registration' => (bool) env('APP_ALLOW_REGISTRATION', false),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    */

    // Español por defecto (mensajes de inicio de sesión en lang/es). El resto cae a inglés.
    'locale' => env('APP_LOCALE', 'es'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],
];
