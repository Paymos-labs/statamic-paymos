<?php

declare(strict_types=1);

return [
    'api_key' => env('PAYMOS_API_KEY', ''),
    'api_secret' => env('PAYMOS_API_SECRET', ''),
    'project_id' => env('PAYMOS_PROJECT_ID', ''),
    'webhook_secret' => env('PAYMOS_WEBHOOK_SECRET', ''),
    'base_url' => env('PAYMOS_BASE_URL', 'https://api.paymos.io'),
];
