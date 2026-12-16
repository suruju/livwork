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
        // 'sandbox' or 'live': stamped on every gateway payment created while
        // the gateway is configured. Set to 'live' only with live keys/URLs.
        'payment_mode' => env('LivWork_PAYMENT_MODE', 'sandbox'),
        // Demo self-approval must be disabled in production.
        'allow_demo_payments' => filter_var(env('LivWork_ALLOW_DEMO_PAYMENTS', 'true'), FILTER_VALIDATE_BOOLEAN),
        'gateways' => [
            'paypal' => [
                'client_id' => env('PAYPAL_CLIENT_ID'),
                'client_secret' => env('PAYPAL_CLIENT_SECRET'),
                'base_url' => env('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'),
                'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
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
        // Amount released to the property owner once the student has
        // arrived and confirmed the home matches the listing (default
        // USD 150). Capped at the protection amount actually paid.
        'host_release_minor' => (int) env('LivWork_ACCOMMODATION_HOST_RELEASE', 15000),
        // Hours the host has to confirm a paid request before it expires
        // and the protection amount is refunded.
        'host_confirm_window_hours' => (int) env('LivWork_HOST_CONFIRM_WINDOW_HOURS', 72),
        // Master switch for the paid protected-reservation flow.
        'enabled' => filter_var(env('LivWork_PROTECTED_RESERVATIONS', 'true'), FILTER_VALIDATE_BOOLEAN),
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
        'bed' => 'Bed provided',
        'wardrobe' => 'Wardrobe',
        'chair' => 'Chair',
        'air_conditioning' => 'Air conditioning',
        'private_kitchen' => 'Private kitchen',
        'refrigerator' => 'Refrigerator',
        'cooking_equipment' => 'Cooking equipment',
        'microwave' => 'Microwave',
        'private_bathroom' => 'Private bathroom',
        'shared_bathroom' => 'Shared bathroom',
        'hot_water' => 'Hot water',
        'bathtub' => 'Bathtub',
        'shower' => 'Shower',
        'washing_machine' => 'Washing machine',
        'dryer' => 'Dryer',
        'laundry_facilities' => 'Laundry facilities',
        'elevator' => 'Elevator',
        'balcony' => 'Balcony',
        'security_access' => 'Secure entry access',
        'near_university' => 'Near a university',
        'near_workplace' => 'Near workplaces',
        'near_shops' => 'Near shops',
    ],

    'property_amenity_groups' => [
        'Bedroom' => ['furnished', 'bed', 'wardrobe', 'desk', 'chair', 'heating', 'air_conditioning'],
        'Kitchen' => ['kitchen', 'private_kitchen', 'refrigerator', 'cooking_equipment', 'microwave'],
        'Bathroom' => ['ensuite', 'private_bathroom', 'shared_bathroom', 'hot_water', 'bathtub', 'shower'],
        'Laundry' => ['laundry', 'washing_machine', 'dryer', 'laundry_facilities'],
        'Connectivity' => ['wifi'],
        'Building' => ['elevator', 'parking', 'garden', 'balcony', 'security_access'],
        'Location' => ['transport', 'near_university', 'near_workplace', 'near_shops'],
        'House' => ['students_only'],
    ],

    'property_safety_features' => [
        'smoke_alarm' => 'Smoke alarm',
        'carbon_monoxide_alarm' => 'Carbon monoxide alarm',
        'fire_extinguisher' => 'Fire extinguisher',
        'emergency_exit_info' => 'Emergency exit information',
        'secure_building_entry' => 'Secure building entry',
        'lockable_room_door' => 'Lockable bedroom door',
        'step_free_access' => 'Step-free access',
        'elevator_access' => 'Elevator access',
    ],

    'property_policy_options' => [
        'guest_policy' => [
            'allowed' => 'Guests allowed',
            'by_agreement' => 'Guests by agreement',
            'not_allowed' => 'No guests',
        ],
        'overnight_guest_policy' => [
            'allowed' => 'Overnight guests allowed',
            'by_agreement' => 'Overnight guests by agreement',
            'not_allowed' => 'No overnight guests',
        ],
        'smoking_policy' => [
            'not_allowed' => 'No smoking',
            'designated_area' => 'Designated outdoor smoking area',
            'allowed_outdoors' => 'Smoking allowed outdoors',
            'allowed' => 'Smoking allowed',
        ],
        'pet_policy' => [
            'not_allowed' => 'No pets',
            'allowed' => 'Pets allowed',
            'by_agreement' => 'Pets by agreement',
        ],
        'alcohol_policy' => [
            'allowed' => 'Alcohol allowed',
            'by_agreement' => 'Alcohol by agreement',
            'not_allowed' => 'No alcohol',
        ],
        'cleaning_responsibility' => [
            'tenants' => 'Tenants clean their own room',
            'shared' => 'Shared cleaning rota',
            'host' => 'Host cleans shared areas',
            'professional' => 'Professional cleaner provided',
        ],
        'cleaning_frequency' => [
            'weekly' => 'Weekly',
            'fortnightly' => 'Fortnightly',
            'monthly' => 'Monthly',
            'as_needed' => 'As needed',
        ],
    ],

    'property_photos' => [
        'max_total' => 12,
        'max_per_upload' => 8,
        'max_kb' => 5120,
    ],

];
