<?php

return [
    // Secret dashboard path, e.g. https://thesecretmoments.com/{ADMIN_PATH}
    'admin_path' => env('ADMIN_PATH', 'admin'),
    // Local development: when no SMS provider is set, the OTP is shown on screen and written to the log
    'otp_dev_bypass' => env('OTP_DEV_BYPASS', false),
    // Full-page HTML cache for guests (category, product, pages), seconds. The home page keeps 10 minutes: flash sales and banners start by time
    'page_cache' => env('PAGE_CACHE', true),
    'page_cache_ttl' => env('PAGE_CACHE_TTL', 3600),
];
