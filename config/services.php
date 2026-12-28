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

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY'),
        'default_lat' => (float) env('GOOGLE_MAPS_DEFAULT_LAT', -6.571589),
        'default_lng' => (float) env('GOOGLE_MAPS_DEFAULT_LNG', 107.758736),
        'delivery_base_fee' => (float) env('DELIVERY_BASE_FEE', 3000),
        'delivery_rate_per_km' => (float) env('DELIVERY_RATE_PER_KM', 2500),
        'delivery_max_radius_km' => (float) env('DELIVERY_MAX_RADIUS_KM', 15),
    ],

    'qris' => [
        'provider' => env('QRIS_GATEWAY_PROVIDER', 'midtrans'),
        'api_url' => env('QRIS_API_URL'),
        'merchant_id' => env('QRIS_MERCHANT_ID'),
        'api_key' => env('QRIS_API_KEY'),
        'server_key' => env('QRIS_SERVER_KEY'),
        'webhook_secret' => env('QRIS_WEBHOOK_SECRET'),
        'is_production' => (bool) env('QRIS_IS_PRODUCTION', false),
    ],

];
