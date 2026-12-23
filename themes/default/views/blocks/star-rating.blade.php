@php
    $rating = max(0.0, min(5.0, (float) ($data['rating'] ?? 4.5)));
    $reviewCount = max(0, (int) ($data['review_count'] ?? 0));
    $itemName = (string) ($data['item_name'] ?? '');
    $filled = preg_match('/^#[0-9a-f]{3,8}$/i', (string) ($data['filled_color'] ?? '')) ? $data['filled_color'] : '#f59e0b';
    $unfilled = preg_match('/^#[0-9a-f]{3,8}$/i', (string) ($data['unfilled_color'] ?? '')) ? $data['unfilled_color'] : '#cbd5e1';
    $emitSchema = (bool) ($data['emit_schema'] ?? false);
@endphp

<div class="cms-block cms-block--star-rating" aria-label="Rated {{ $rating }} out of 5" style="display: inline-flex; align-items: center; gap: 0.5rem; margin: 0.5rem 0;">
    <span style="font-size: 1.25rem; letter-spacing: 0.1em;">
        @for ($i = 1; $i <= 5; $i++)
            <span style="color: {{ $rating >= $i - 0.25 ? $filled : $unfilled }};">&#9733;</span>
        @endfor
    </span>
    <span style="font-size: 0.875rem; font-weight: 600;">{{ number_format($rating, 1) }}</span>
    @if ($reviewCount > 0)
        <span style="font-size: 0.8125rem; color: var(--cms-color-muted, #64748b);">({{ $reviewCount }} reviews)</span>
    @endif
</div>
@if ($emitSchema && ! ($editorMode ?? false) && $itemName !== '' && $reviewCount > 0)
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $itemName, 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $rating, 'reviewCount' => $reviewCount]], JSON_UNESCAPED_SLASHES) !!}</script>
@endif
