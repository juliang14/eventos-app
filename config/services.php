<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    /*
    |--------------------------------------------------------------------------
    | API de WhatsApp (whatsapp-service)
    |--------------------------------------------------------------------------
    |
    | url: dirección del servicio. En el servidor es http://whatsapp:3000
    |      (red interna de Docker); en el PC, http://127.0.0.1:3000.
    | key: la misma NODE_API_KEY del servicio (32+ caracteres).
    | gap_seconds: pausa entre un mensaje y el siguiente al enviar en cola.
    | timeout: segundos de espera por envío (un video tarda más que un texto).
    | retry_wait: segundos de espera antes de reintentar cuando WhatsApp Web se
    |      recargó en pleno envío.
    |
    */

    'whatsapp' => [
        'url' => rtrim((string) env('WHATSAPP_URL', 'http://127.0.0.1:3000'), '/'),
        'key' => env('WHATSAPP_API_KEY'),
        'gap_seconds' => (int) env('WHATSAPP_GAP_SECONDS', 20),
        'timeout' => (int) env('WHATSAPP_TIMEOUT', 150),
        'retry_wait' => (int) env('WHATSAPP_RETRY_WAIT', 8),
        // Tamaño máximo del adjunto del evento. No puede pasar del MAX_MEDIA_MB del
        // servicio ni de upload_max_filesize de PHP (docker/php.ini).
        'max_media_mb' => (int) env('WHATSAPP_MAX_MEDIA_MB', 64),
    ],

];
