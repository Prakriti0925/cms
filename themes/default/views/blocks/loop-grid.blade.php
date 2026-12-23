@php
    $depth = (int) ($context['loop_depth'] ?? 0);
    $source = in_array($data['source'] ?? 'posts', ['posts', 'pages'], true) ? $data['source'] : 'posts';
    $limit = max(1, min(24, (int) ($data['limit'] ?? 6)));
    $cols = max(1, min(4, (int) ($data['columns'] ?? 3)));
    $sort = (string) ($data['sort'] ?? 'latest');
    $categorySlug = trim((string) ($data['category_slug'] ?? ''));
    $tagSlug = trim((string) ($data['tag_slug'] ?? ''));
    $emptyMessage = (string) ($data['empty_message'] ?? 'No items found.');
    $items = collect();

    if ($depth < 1) {
        if ($source === 'pages') {
            $q = \App\Content\Models\Page::query()->published()->with(['author']);
        } else {
            $q = \App\Content\Models\Post::query()->published()->with(['author', 'featuredMedia', 'category']);
            if ($categorySlug !== '') {
                $q->whereHas('category', fn ($cq) => $cq->where('slug', $categorySlug));
            }
            if ($tagSlug !== '') {
                $q->whereHas('tags', fn ($tq) => $tq->where('slug', $tagSlug));
            }
        }

        if ($sort === 'oldest') {
            $q->oldest('published_at');
        } elseif ($sort === 'title_asc') {
            $q->orderBy('title');
        } else {
            $q->latest('published_at');
        }

        $items = $q->limit($limit)->get();
    }

    $templateId = ! empty($data['template_id']) ? (int) $data['template_id'] : null;
    $loopPreset = $templateId ? \App\PageBuilder\Models\BlockPreset::query()->find($templateId) : null;
    $renderer = app(\App\PageBuilder\PageRenderer::class);
@endphp

<section class="cms-block cms-block--loop-grid" style="margin: 1.5rem 0;">
    @if ($depth >= 1)
        <p style="font-size: 0.875rem; color: var(--cms-color-muted);">Nested Loop Grid skipped (max depth reached).</p>
    @elseif ($items->isEmpty())
        <p style="color: var(--cms-color-muted);">{{ $emptyMessage }}</p>
    @else
        <div style="display: grid; grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr)); gap: 1.5rem;">
            @foreach ($items as $item)
                @if ($loopPreset !== null)
                    <div class="cms-loop-item">
                        {!! $renderer->render([
                            'schema_version' => 1,
                            'blocks' => [[
                                'type' => $loopPreset->block_type,
                                'schema_version' => $loopPreset->schema_version,
                                'data' => is_array($loopPreset->data) ? $loopPreset->data : [],
                            ]],
                        ], array_merge($context ?? [], ['item' => $item, 'loop_depth' => $depth + 1])) !!}
                    </div>
                @else
                    @php
                        $itemUrl = $item instanceof \App\Content\Models\Post
                            ? url('/blog/'.$item->slug)
                            : url($item->slug === 'home' ? '/' : '/'.$item->slug);
                        $itemExcerpt = $item instanceof \App\Content\Models\Post
                            ? ($item->excerpt ?? '')
                            : ($item->meta_description ?? '');
                    @endphp
                    <article style="border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.5rem); padding: 1.25rem; background: var(--cms-color-surface, #fff);">
                        <h3 style="margin: 0 0 0.5rem; font-size: 1.125rem;">
                            <a href="{{ $itemUrl }}" style="color: var(--cms-color-text); text-decoration: none;">{{ $item->title }}</a>
                        </h3>
                        @if ($itemExcerpt !== '')
                            <p style="margin: 0 0 0.75rem; font-size: 0.875rem; color: var(--cms-color-muted);">{{ $itemExcerpt }}</p>
                        @endif
                        <div style="font-size: 0.75rem; color: var(--cms-color-muted);">
                            {{ $item->author?->name ?? 'Editorial' }}
                            @if ($item->published_at)
                                &middot; {{ $item->published_at->toFormattedDateString() }}
                            @endif
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
    @endif
</section>
