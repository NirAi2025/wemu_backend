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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stripe' => [
        'key' => env('STRIPE_PUBLIC_KEY'),
        'secret' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'usd'),
    ],

    'apple' => [
        'team_id' => env('APPLE_TEAM_ID', 'BA966UTYZB'),
        'bundle_id' => env('APPLE_BUNDLE_ID', 'com.wemu.app'),
    ],

    'android' => [
        'package_name' => env('ANDROID_PACKAGE_NAME', 'com.onlinemusic.wemu'),
        'sha256_cert_fingerprints' => env('ANDROID_SHA256_FINGERPRINT', ''),
    ],

    'deeplink' => [
        'base_url' => env('APP_DEEPLINK_BASE_URL', env('APP_URL', 'https://wemu.online')),
    ],

];
