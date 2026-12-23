@php
    $post = $context['post'] ?? null;
    $page = $context['page'] ?? null;
    $record = $post ?? $page;
    $author = $context['author'] ?? $record?->author;

    $rawText = '';
    if ($post instanceof \App\Content\Models\Post) {
        $rawText = strip_tags((string) ($post->body ?? '').' '.(string) ($post->excerpt ?? ''));
    } elseif ($page instanceof \App\Content\Models\Page && is_array($page->document['blocks'] ?? null)) {
        $rawText = strip_tags(json_encode($page->document['blocks']) ?: '');
    }
    $words = max(1, str_word_count($rawText));
    $readMinutes = max(1, (int) ceil($words / 200));
@endphp

<div class="cms-block cms-block--meta-bar" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; font-size: 0.875rem; color: var(--cms-color-muted, #64748b); margin: 0.75rem 0;">
    @if (! empty($data['show_author']) && $author)
        <span>By <strong style="color: var(--cms-color-text, #0f172a);">{{ $author->name }}</strong></span>
    @endif
    @if (! empty($data['show_published']) && $record?->published_at)
        <span>Published {{ $record->published_at->toFormattedDateString() }}</span>
    @endif
    @if (! empty($data['show_updated']) && $record?->updated_at)
        <span>Updated {{ $record->updated_at->toFormattedDateString() }}</span>
    @endif
    @if (! empty($data['show_read_time']))
        <span>{{ $readMinutes }} min read</span>
    @endif
    @if (! empty($data['show_taxonomy']) && $post instanceof \App\Content\Models\Post && $post->category)
        <a href="{{ url('/category/'.$post->category->slug) }}" style="background: var(--cms-color-surface, #f1f5f9); color: var(--cms-color-text, #0f172a); padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; text-decoration: none;">{{ $post->category->name }}</a>
    @endif
</div>
