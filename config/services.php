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

    'luna' => [
        'api_key' => env('LUNA_API_KEY'),
        'allowed_wa_number' => env('LUNA_ALLOWED_WA_NUMBER'),
        'kb_path' => env('LUNA_KB_PATH', storage_path('app/luna-knowledge-base')),
    ],

    'ning' => [
        'webhook_secret' => env('NING_WEBHOOK_SECRET'),
    ],

    'puti_hotline' => [
        'wa_url' => env('PUTI_WA_URL', 'https://wa.me/message/GLS2FBCNLC52G1'),
        'wa_number' => env('PUTI_WA_NUMBER', ''),
        'hours_label' => env('PUTI_SERVICE_HOURS_LABEL', 'Senin s.d. Jumat, 08:00-16:00 WIB'),
        'location' => env('PUTI_LOCATION', 'Direktorat PuTI, Telkom University Surabaya'),
    ],

];
