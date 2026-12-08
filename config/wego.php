<?php

return [
    'matching' => [
        'default_origin_radius_km' => 5.0,
        'default_destination_radius_km' => 5.0,
        'max_radius_km' => 15.0,
    ],

    'cost_split' => [
        'road_winding_factor' => 1.25,
        'fuel_price_brl_per_liter' => 6.19,
        'avg_consumption_km_per_liter' => 10.5,
        'maintenance_brl_per_km' => 0.18,
        'minimum_per_person_brl' => 2.50,
    ],

    'privacy' => [
        // Approximate fuzz radius in meters (250m to 450m) for LGPD origin masking
        'mask_min_meters' => 250,
        'mask_max_meters' => 450,
    ],

    'trips' => [
        // Number of upcoming days to pre-generate recurring ride_trips upon acceptance
        'schedule_horizon_days' => 14,
    ],

    'idempotency' => [
        'ttl_hours' => 24,
    ],

    'auth' => [
        'verification_code_ttl_minutes' => 15,
        'verification_code_max_attempts' => 5,
        'verification_resend_cooldown_seconds' => 60,
    ],

    'detour' => [
        'min_km' => 0.0,
        'max_km' => 50.0,
        'default_driver_km' => 3.0,
    ],

    'pricing' => [
        'bus_fare_brl' => 5.10,
        'reference_distance_km' => 7.0,
        'service_fee_percent' => 12.0,
        'minimum_contribution_brl' => 2.50,
    ],

    'routing' => [
        'osrm_base_url' => env('WEGO_OSRM_URL', 'https://router.project-osrm.org'),
        'timeout_seconds' => 4,
        'fallback_road_factor' => 1.25,
    ],
];
