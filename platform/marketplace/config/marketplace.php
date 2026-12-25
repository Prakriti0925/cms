<?php

declare(strict_types=1);

return [
    'webhook_secret' => (string) env('MARKETPLACE_WEBHOOK_SECRET', ''),
    'signing_private_key' => (string) env('MARKETPLACE_SIGNING_PRIVATE_KEY', ''),
    'download_ttl' => (int) env('MARKETPLACE_DOWNLOAD_TTL', 15),
    'allowed_return_hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MARKETPLACE_ALLOWED_RETURN_HOSTS', '127.0.0.1,localhost')),
    ))),
    'allowed_return_path_prefix' => (string) env('MARKETPLACE_ALLOWED_RETURN_PATH_PREFIX', '/admin/marketplace-browser'),
];
