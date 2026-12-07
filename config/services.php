<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // T-251b: SocialBridge OAuth — one-click connect for Meta (Facebook + Instagram)
    // and TikTok. Credentials come from .env only; no keys in code.
    // The owner registers the apps + App Review; nothing here activates until
    // META_APP_ID / META_APP_SECRET / TIKTOK_CLIENT_KEY / TIKTOK_CLIENT_SECRET are set.
    'meta' => [
        'client_id' => env('META_APP_ID'),
        'client_secret' => env('META_APP_SECRET'),
        'redirect_uri' => env('META_REDIRECT_URI'),
        'facebook_redirect_uri' => env('META_FACEBOOK_REDIRECT_URI'),
        'instagram_redirect_uri' => env('META_INSTAGRAM_REDIRECT_URI'),
        'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
        'authorize_url' => env('META_AUTHORIZE_URL', 'https://www.facebook.com/v21.0/dialog/oauth'),
        'scopes' => ['pages_show_list', 'pages_manage_posts', 'instagram_basic', 'instagram_content_publish', 'business_management'],
    ],

    'tiktok' => [
        'client_key' => env('TIKTOK_CLIENT_KEY'),
        'client_secret' => env('TIKTOK_CLIENT_SECRET'),
        'redirect_uri' => env('TIKTOK_REDIRECT_URI'),
        'authorize_url' => env('TIKTOK_AUTHORIZE_URL', 'https://www.tiktok.com/v2/auth/authorize/'),
        'token_url' => env('TIKTOK_TOKEN_URL', 'https://open.tiktokapis.com/v2/oauth/token/'),
        'scopes' => ['user.info.basic', 'video.publish', 'video.upload'],
    ],

    // Vision Service (Frigate/YOLO) — hantar peristiwa CCTV ke AI BIJAN.
    'vision' => [
        'webhook_secret' => env('VISION_WEBHOOK_SECRET'),
        'alert_min_confidence' => (float) env('VISION_ALERT_MIN_CONFIDENCE', 0.8),
        'alerts_per_camera_per_hour' => (int) env('VISION_ALERTS_PER_HOUR', 10),
        'alert_log_channel' => env('VISION_ALERT_LOG_CHANNEL', 'single'),
        // Aktifkan hanya selepas pemacu B-Notify (WhatsApp/SMS) wujud.
        'alert_via_notify' => (bool) env('VISION_ALERT_VIA_NOTIFY', false),
    ],

];
