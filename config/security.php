<?php

return [
    // off | report-only | enforce. Start with report-only, browse the whole site and the checkout with the browser
    // console open, then switch to enforce. The policy below allows the hosts this project uses
    // (Bootstrap CDN, Razorpay Checkout, Google Analytics). 'unsafe-inline' stays because pages use small inline scripts.
    'csp_mode' => env('CSP_MODE', 'report-only'),

    'csp' => [
        'default-src' => ["'self'"],
        'script-src' => ["'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net', 'https://checkout.razorpay.com', 'https://www.googletagmanager.com'],
        'style-src' => ["'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net', 'https://fonts.googleapis.com'],
        'img-src' => ["'self'", 'data:', 'https:'],
        'font-src' => ["'self'", 'data:', 'https://cdn.jsdelivr.net', 'https://fonts.gstatic.com'],
        'connect-src' => ["'self'", 'https://*.razorpay.com', 'https://www.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com'],
        'frame-src' => ["'self'", 'https://*.razorpay.com'],
        'media-src' => ["'self'", 'https:'],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'", 'https://*.razorpay.com'],
        'frame-ancestors' => ["'self'"],
    ],

    // Comma-separated IPs or CIDR ranges allowed to open /admin. Empty = no restriction.
    'admin_ip_allowlist' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP_ALLOWLIST', ''))))),

    // Pages that belong to a signed-in person or to staff: never cached, never indexed.
    'private_paths' => ['admin', 'admin/*', 'dashboard', 'dashboard/*', 'profile', 'profile/*', 'listings', 'listings/*', 'billing', 'billing/*',
        'checkout/*', 'enquiries', 'enquiries/*', 'leads', 'leads/*', 'requirements', 'requirements/*', 'saved', 'saved-searches', 'notifications', 'notifications/*',
        'verification', 'verification/*', 'login', 'login/*', 'register', 'register/*', 'forgot-password', 'reset-password/*', 'email/*', 'promote/*'],
];
