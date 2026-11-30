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

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'meta' => [
        'verify_token' => env('META_VERIFY_TOKEN'),
        'page_access_token' => env('META_PAGE_ACCESS_TOKEN'),
        'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'handover_label' => env('META_HANDOVER_LABEL', 'Human Takeover'),
        'fb_inbox_app_id' => env('META_FB_INBOX_APP_ID', '263902037430900'),
        'ig_inbox_app_id' => env('META_IG_INBOX_APP_ID', '1217981644879628'),
    ],

    'facebook' => [
        'login_enabled' => filter_var(env('FACEBOOK_LOGIN_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'client_id' => env('META_APP_ID'),
        'client_secret' => env('META_APP_SECRET'),
        'redirect' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/auth/facebook/callback',
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Neil (Owner)'),
        'email' => env('ADMIN_EMAIL', 'admin@ascentsfragrance.com'),
        'password' => env('ADMIN_PASSWORD', 'password123'),
    ],

];
