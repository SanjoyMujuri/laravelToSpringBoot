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
        'token' => env('POSTMARK_TOKEN'),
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
    'elk' => [
        'host' => env('ELK_HOST'),
        'host_ip' => env('ELK_HOST_IP'),
        'username' => env('ELK_USERNAME'),
        'password' => env('ELK_PASSWORD'),
        'indices' => env('ELK_INDICES') ? explode(',', env('ELK_INDICES')) : ['apy_july', 'apy_family_member_data_all_z1', 'apy_family_member_data_all_z2'],
        'elk_db' => env('ELK_DB', 2),
    ],
    'wb_ifms_sms' => [
        'endpoint' => env('WB_IFMS_SMS_ENDPOINT', '172.25.157.68/notification/'),
        'feed_id' => env('WB_IFMS_SMS_FEED_ID', '383807'),
        'template_id_loginOtp' => env('WB_IFMS_SMS_TEMPLATE_ID_LOGIN_OTP', '1307173227275857263'),
    ],

];
