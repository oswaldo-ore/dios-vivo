<?php

return [
    // Exact origin without a trailing slash or path. HTTP loopback is local-only.
    'origin' => env('GATEWAY_ORIGIN'),
    'project_token' => env('GATEWAY_PROJECT_TOKEN'),
    'integration_id' => env('GATEWAY_LOGIN_INTEGRATION_ID'),

    // For HTTPS, comma-separated exact DNS names and operator-verified IPv4/IPv6 pins
    // for this origin. No discovery or DNS fallback; update pins before IP rotation.
    'allowed_hosts' => explode(',', (string) env('GATEWAY_ALLOWED_HOSTS', '')),
    'allowed_ips' => explode(',', (string) env('GATEWAY_ALLOWED_IPS', '')),

    // Persistent and private; outside Laravel's disposable application cache.
    'lifecycle_path' => env('GATEWAY_LIFECYCLE_PATH', storage_path('app/gateway-lifecycle')),
];
