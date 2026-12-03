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

    'veepro' => [
        'stripe_secret' => env('STRIPE_SECRET_KEY'),
        'stripe_test_secret' => env('STRIPE_TEST_SECRET_KEY'),
        'stripe_live_secret' => env('STRIPE_LIVE_SECRET_KEY'),
        'stripe_webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'stripe_success_url' => env('STRIPE_SUCCESS_URL'),
        'stripe_cancel_url' => env('STRIPE_CANCEL_URL'),
        'proxy_credentials_key' => env('PROXY_CREDENTIALS_KEY'),
        'backup_dir' => env('BACKUP_DIR'),
    ],

];
