<?php

return [
    'enabled' => env('WHATSAPP_ENABLED', false),
    'provider' => env('WHATSAPP_PROVIDER', 'click_to_chat'),
    'test_mode' => env('WHATSAPP_TEST_MODE', true),
    'test_number' => env('WHATSAPP_TEST_NUMBER'),
    'business_number' => env('WHATSAPP_BUSINESS_NUMBER'),
    'country_code' => env('WHATSAPP_COUNTRY_CODE', '51'),
    'timezone' => env('WHATSAPP_TIMEZONE', 'America/Lima'),
    'cloud' => [
        'enabled' => env('WHATSAPP_CLOUD_API_ENABLED', false),
        'api_version' => env('WHATSAPP_API_VERSION'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'webhook_verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
    ],
];
