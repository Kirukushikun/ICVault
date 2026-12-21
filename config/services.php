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

    // Fetches YouTube audio for Lab Vault's Stem Splitter. YouTube now needs a
    // JavaScript runtime to unlock its streams; "node" or "node:/path/to/node".
    'ytdlp' => [
        'binary' => env('YTDLP_BINARY', 'yt-dlp'),
        'js_runtime' => env('YTDLP_JS_RUNTIME', 'node'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5'),
        // Independent of whether a key is configured — lets AI generation be
        // switched off deliberately (e.g. while on a free/limited plan)
        // rather than only failing when a call is actually attempted.
        'enabled' => env('AI_IMPORT_ENABLED', true),
    ],

];
