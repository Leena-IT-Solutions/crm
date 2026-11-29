<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'sms' => [
        'provider' => env('SMS_PROVIDER', 'log'),
        'sender_id' => env('SMS_SENDER_ID', 'CRMSMS'),
        'msg91_auth_key' => env('MSG91_AUTH_KEY'),
        'msg91_default_template_id' => env('MSG91_DEFAULT_TEMPLATE_ID'),
        'fast2sms_api_key' => env('FAST2SMS_API_KEY'),
    ],

    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'log'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', 'crm_meta_verify_2026'),
    ],

];
