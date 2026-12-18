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

    'result_sms' => [
        'url' => env('RESULT_SMS_URL'),
        'token' => env('RESULT_SMS_TOKEN'),
    ],

    'fee_sms' => [
        'url' => env('FEE_SMS_URL'),
        'token' => env('FEE_SMS_TOKEN'),
        'queue_connection' => env('FEE_SMS_QUEUE_CONNECTION', 'database'),
    ],

    'communication' => [
        'url' => env('COMMUNICATION_SMS_URL'),
        'balance_url' => env('COMMUNICATION_SMS_BALANCE_URL'),
        'balance_academy_id' => env('COMMUNICATION_SMS_BALANCE_ACADEMY_ID'),
        'token' => env('COMMUNICATION_SMS_TOKEN'),
        'webhook_secret' => env('COMMUNICATION_WEBHOOK_SECRET'),
        'queue_connection' => env('COMMUNICATION_QUEUE_CONNECTION', 'database'),
    ],

    'whatsapp_bridge' => [
        'port' => env('WHATSAPP_BRIDGE_PORT', 3091),
        'token' => env('WHATSAPP_BRIDGE_TOKEN'),
    ],

    'whatsapp' => [
        'version' => env('WHATSAPP_GRAPH_VERSION'),
        'phone_number_id' => env('WHATSAPP_TEST_PHONE_NUMBER_ID'),
        'token' => env('WHATSAPP_TEST_ACCESS_TOKEN'),
        'test_recipient' => env('WHATSAPP_TEST_RECIPIENT'),
        'test_template' => env('WHATSAPP_TEST_TEMPLATE', 'hello_world'),
        'test_language' => env('WHATSAPP_TEST_LANGUAGE', 'en_US'),
    ],

    'attendance_sms' => [
        'url' => env('ATTENDANCE_SMS_URL'),
        'token' => env('ATTENDANCE_SMS_TOKEN'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
