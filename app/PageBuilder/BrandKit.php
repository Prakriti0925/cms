<?php

namespace App\PageBuilder;

use App\Core\Models\SiteSetting;

class BrandKit
{
    /**
     * Return clickable brand color swatches derived from active SiteSetting theme tokens.
     *
     * @return array<string, string>
     */
    public function swatches(): array
    {
        $tokens = SiteSetting::getValue('theme.tokens', []);
        $tokens = is_array($tokens) ? $tokens : [];

        return [
            'Primary' => (string) ($tokens['--cms-color-primary'] ?? '#1d4ed8'),
            'Secondary' => (string) ($tokens['--cms-color-secondary'] ?? '#0f766e'),
            'Accent' => (string) ($tokens['--cms-color-accent'] ?? '#d97706'),
            'Surface' => (string) ($tokens['--cms-color-surface'] ?? '#f8fafc'),
            'Ink' => (string) ($tokens['--cms-color-text'] ?? '#0f172a'),
            'White' => '#ffffff',
        ];
    }
}
