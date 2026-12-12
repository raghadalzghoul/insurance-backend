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

    'yasmina' => [
        'base_url' => env('YASMINA_BASE_URL', 'https://staging.yasmina.ai'),
        'client_id' => env('YASMINA_CLIENT_ID'),
        'client_secret' => env('YASMINA_CLIENT_SECRET'),
        'timeout' => env('YASMINA_TIMEOUT', 15),
        'redirect_url' => env('FRONTEND_URL', 'http://localhost:5173').'/payment-result?yasmina_policy_id=policyID',
    ],

];
