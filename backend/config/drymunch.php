<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    'free_delivery_threshold' => (int) env('DRYMUNCH_FREE_DELIVERY_THRESHOLD', 1500),
    'shipping_fees' => [
        'dhaka' => (int) env('DRYMUNCH_DHAKA_SHIPPING_FEE', 80),
        'outside' => (int) env('DRYMUNCH_OUTSIDE_SHIPPING_FEE', 120),
    ],
    'otp' => [
        'driver' => env('DRYMUNCH_SMS_DRIVER', 'log'),
        'ttl_minutes' => (int) env('DRYMUNCH_OTP_TTL_MINUTES', 5),
        'cooldown_seconds' => (int) env('DRYMUNCH_OTP_COOLDOWN_SECONDS', 30),
        'max_hourly_requests' => (int) env('DRYMUNCH_OTP_MAX_HOURLY', 5),
        'max_attempts' => (int) env('DRYMUNCH_OTP_MAX_ATTEMPTS', 5),
        'expose_dev_code' => filter_var(env('DRYMUNCH_OTP_EXPOSE_DEV_CODE', false), FILTER_VALIDATE_BOOLEAN),
    ],
    'sms' => [
        'whatsapp_cloud_token' => env('WHATSAPP_CLOUD_TOKEN', ''),
        'whatsapp_phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'ssl_wireless_api_token' => env('SSL_WIRELESS_API_TOKEN', ''),
        'ssl_wireless_sid' => env('SSL_WIRELESS_SID', ''),
    ],
    'payment' => [
        'mode' => env('DRYMUNCH_PAYMENT_MODE', 'sandbox'),
        'bkash' => [
            'base_url' => env('BKASH_BASE_URL', ''),
            'app_key' => env('BKASH_APP_KEY', ''),
            'app_secret' => env('BKASH_APP_SECRET', ''),
            'username' => env('BKASH_USERNAME', ''),
            'password' => env('BKASH_PASSWORD', ''),
        ],
        'nagad' => [
            'base_url' => env('NAGAD_BASE_URL', ''),
            'merchant_id' => env('NAGAD_MERCHANT_ID', ''),
            'public_key' => env('NAGAD_PUBLIC_KEY', ''),
            'private_key' => env('NAGAD_PRIVATE_KEY', ''),
        ],
        'sslcommerz' => [
            'store_id' => env('SSLCOMMERZ_STORE_ID', ''),
            'store_password' => env('SSLCOMMERZ_STORE_PASSWORD', ''),
            'sandbox' => filter_var(env('SSLCOMMERZ_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],
    'courier' => [
        'mode' => env('DRYMUNCH_COURIER_MODE', 'sandbox'),
        'steadfast' => [
            'base_url' => env('STEADFAST_BASE_URL', 'https://portal.packzy.com/api/v1'),
            'api_key' => env('STEADFAST_API_KEY', ''),
            'secret_key' => env('STEADFAST_SECRET_KEY', ''),
        ],
        'redx' => [
            'base_url' => env('REDX_BASE_URL', 'https://openapi.redx.com.bd/v1.0.0-beta'),
            'token' => env('REDX_ACCESS_TOKEN', ''),
        ],
    ],
];
