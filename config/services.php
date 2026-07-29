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

    // Blok konfigurasi Blockchain Explorer
    'blockchain' => [
        'explorer_url' => env(
            'BLOCKCHAIN_EXPLORER_URL',
            'https://sepolia.etherscan.io/tx'
        ),
    ],

    // Blok konfigurasi IPFS Gateway
    'ipfs' => [
        'gateway_url' => env(
            'IPFS_GATEWAY_URL',
            'https://gateway.pinata.cloud/ipfs'
        ),
    ],

    // Blok konfigurasi Pinata
    'pinata' => [
        'api_key' => env('PINATA_API_KEY'),
        'api_secret' => env('PINATA_SECRET_API_KEY'),
    ],
];
