<?php

return [

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'meta' => [
        'verify_token' => env('META_VERIFY_TOKEN'),
        'page_access_token' => env('META_PAGE_ACCESS_TOKEN'),
        'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'handover_label' => env('META_HANDOVER_LABEL', 'Human Takeover'),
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
        'password' => env('ADMIN_PASSWORD'),
    ],

];
