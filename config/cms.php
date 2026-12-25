<?php

declare(strict_types=1);

return [
    'marketplace_url' => (string) env('MARKETPLACE_PUBLIC_URL', 'http://127.0.0.1:8001'),
    'marketplace_token' => (string) env('MARKETPLACE_API_TOKEN', ''),
    'package_signing_keys' => array_filter([
        'mkt-2026-01' => (string) env('MARKETPLACE_SIGNING_PUBLIC_KEY', ''),
    ], static fn (string $key): bool => $key !== ''),
];
