<?php

return [

    'admin' => [
        'name' => env('LivWork_ADMIN_NAME', 'LivWork Admin'),
        'email' => env('LivWork_ADMIN_EMAIL', 'admin@livwork.test'),
        'password' => env('LivWork_ADMIN_PASSWORD'),
    ],

    'contact' => [
        'email' => env('LivWork_CONTACT_EMAIL') ?: env('MAIL_FROM_ADDRESS', 'hello@example.com'),
    ],

    'currencies' => [
        'GBP' => '£',
        'EUR' => '€',
        'USD' => '$',
        'CAD' => 'C$',
        'AUD' => 'A$',
    ],

    'company_sizes' => [
        '1-10' => '1-10 employees',
        '11-50' => '11-50 employees',
        '51-200' => '51-200 employees',
        '201-500' => '201-500 employees',
        '501-1000' => '501-1,000 employees',
        '1000+' => '1,000+ employees',
    ],

    'matching' => [
        'recommended_threshold' => (int) env('LivWork_MATCH_THRESHOLD', 40),
        'dashboard_limit' => 3,
    ],

    'candidate_unlock' => [
        'default_price_minor' => (int) env('LivWork_CANDIDATE_UNLOCK_PRICE', 2900),
        'default_currency' => env('LivWork_CANDIDATE_UNLOCK_CURRENCY', 'GBP'),
        'default_free_preview_limit' => (int) env('LivWork_FREE_PREVIEW_LIMIT', 1),
        'default_applicant_free_preview_limit' => (int) env('LivWork_APPLICANT_FREE_PREVIEW_LIMIT', 1),
        'max_price_minor' => 1000000,
        'max_free_preview_limit' => 50,
    ],

    'appointment' => [
        'amount_minor' => (int) env('LivWork_APPOINTMENT_AMOUNT', 10000),
        'refundable_minor' => (int) env('LivWork_APPOINTMENT_REFUNDABLE', 6500),
        'currency' => env('LivWork_APPOINTMENT_CURRENCY', 'USD'),
        'gateways' => [
            'paypal' => [
                'client_id' => env('PAYPAL_CLIENT_ID'),
                'client_secret' => env('PAYPAL_CLIENT_SECRET'),
                'base_url' => env('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'),
            ],
            'fonepay' => [
                'merchant_id' => env('FONEPAY_MERCHANT_ID'),
                'secret_key' => env('FONEPAY_SECRET_KEY'),
                'gateway_url' => env('FONEPAY_GATEWAY_URL', 'https://dfbqat03.fonepay.com/nqf'),
                'inquiry_url' => env('FONEPAY_INQUIRY_URL'),
            ],
        ],
    ],

    'accommodation_reserve' => [
        'amount_minor' => (int) env('LivWork_ACCOMMODATION_RESERVE_AMOUNT', 10000),
        'refundable_minor' => (int) env('LivWork_ACCOMMODATION_RESERVE_REFUNDABLE', 6500),
        'currency' => env('LivWork_ACCOMMODATION_RESERVE_CURRENCY', 'USD'),
    ],

    'location_autocomplete' => [
        'default_provider' => 'photon',
        'photon_url' => 'https://photon.komoot.io',
        'language' => 'en',
        'limit' => 6,
        'timeout' => 4,
    ],

    'property_amenities' => [
        'wifi' => 'Wi-Fi',
        'furnished' => 'Furnished',
        'kitchen' => 'Shared kitchen',
        'laundry' => 'Laundry',
        'heating' => 'Heating',
        'desk' => 'Desk in room',
        'ensuite' => 'En-suite bathroom',
        'parking' => 'Parking',
        'garden' => 'Garden',
        'transport' => 'Near public transport',
        'students_only' => 'Students only',
    ],

];
