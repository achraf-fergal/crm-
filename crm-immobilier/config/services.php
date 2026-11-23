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

    'maquette' => [
        'base_url' => env('MAQUETTE_API_BASE_URL', 'http://127.0.0.1:8000'),
        'status_url' => env('MAQUETTE_STATUS_API_URL'),
        'allowed_hosts' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('MAQUETTE_ALLOWED_HOSTS', ''))
        ))),
        'token' => env('MAQUETTE_API_TOKEN', 'MouzouneSecretSyncKey2026'),
        'plans_path' => env('MAQUETTE_PLANS_PATH', dirname(base_path()) . '/interactive_mouzoune/vr/vr00/plans'),
    ],

];
