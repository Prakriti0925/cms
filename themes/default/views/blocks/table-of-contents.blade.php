@php
    $title = (string) ($data['title'] ?? 'On this page');
    $maxDepth = (string) ($data['max_depth'] ?? 'h3');
    $allowedLevels = match ($maxDepth) {
        'h2' => ['h2'],
        'h4' => ['h2', 'h3', 'h4'],
        default => ['h2', 'h3'],
    };

    $page = $context['page'] ?? null;
    $docBlocks = is_array($page?->document['blocks'] ?? null) ? $page->document['blocks'] : [];
    $headings = [];
    foreach ($docBlocks as $b) {
        if (($b['type'] ?? '') === 'heading') {
            $lvl = strtolower((string) ($b['data']['level'] ?? 'h2'));
            $text = trim((string) ($b['data']['heading'] ?? ''));
            if ($text !== '' && in_array($lvl, $allowedLevels, true)) {
                $headings[] = [
                    'level' => $lvl,
                    'text' => $text,
                    'id' => \Illuminate\Support\Str::slug($text),
                ];
            }
        }
    }
@endphp

<nav class="cms-block cms-block--toc" aria-label="{{ $title }}" style="border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.5rem); padding: 1rem 1.25rem; background: var(--cms-color-surface, #f8fafc); margin: 1rem 0;">
    @if ($title !== '')
        <div style="font-weight: 700; font-size: 0.875rem; margin-bottom: 0.5rem;">{{ $title }}</div>
    @endif
    @if ($headings === [])
        <p style="margin: 0; font-size: 0.8125rem; color: var(--cms-color-muted, #64748b);">Add H2–H4 headings to populate the Table of Contents.</p>
    @else
        <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.875rem;">
            @foreach ($headings as $h)
                <li style="padding-left: {{ $h['level'] === 'h4' ? '1.5rem' : ($h['level'] === 'h3' ? '0.75rem' : '0') }};">
                    <a href="#{{ $h['id'] }}" style="color: var(--cms-color-primary, #1d4ed8); text-decoration: none;">{{ $h['text'] }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</nav>
