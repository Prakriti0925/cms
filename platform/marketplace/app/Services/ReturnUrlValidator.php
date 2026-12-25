<?php

declare(strict_types=1);

namespace App\Services;

class ReturnUrlValidator
{
    public function validate(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || str_starts_with($trimmed, '//') || preg_match('/[\x00-\x1F\x7F\s]/', $trimmed) === 1) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '') {
            return null;
        }

        $allowedHosts = array_map(
            static fn (mixed $item): string => strtolower(trim((string) $item)),
            (array) config('marketplace.allowed_return_hosts', ['127.0.0.1', 'localhost']),
        );

        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        $prefix = (string) config('marketplace.allowed_return_path_prefix', '/admin/marketplace-browser');

        if ($prefix !== '' && (! str_starts_with($path, $prefix) || str_contains($path, '..'))) {
            return null;
        }

        return $trimmed;
    }
}
