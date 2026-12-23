@php
    $sep = (string) ($data['separator'] ?? '/');
    $showHome = (bool) ($data['show_home'] ?? true);
    $homeLabel = (string) ($data['home_label'] ?? 'Home');
    $page = $context['page'] ?? null;
    $post = $context['post'] ?? null;

    $trail = [];
    if ($showHome) {
        $trail[] = ['label' => $homeLabel, 'url' => url('/')];
    }

    if ($post instanceof \App\Content\Models\Post) {
        $trail[] = ['label' => 'Blog', 'url' => url('/blog')];
        if ($post->category !== null) {
            $trail[] = ['label' => (string) $post->category->name, 'url' => url('/category/'.$post->category->slug)];
        }
        $trail[] = ['label' => (string) $post->title, 'url' => url('/blog/'.$post->slug)];
    } elseif ($page instanceof \App\Content\Models\Page && $page->slug !== 'home') {
        $trail[] = ['label' => (string) $page->title, 'url' => url('/'.$page->slug)];
    }

    $ldItems = [];
    foreach ($trail as $idx => $crumb) {
        $ldItems[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'name' => $crumb['label'],
            'item' => $crumb['url'],
        ];
    }
    $jsonLd = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $ldItems,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp

<nav class="cms-block cms-block--breadcrumbs" aria-label="Breadcrumb" style="margin: 0.75rem 0; font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">
    <ol style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.375rem; list-style: none; margin: 0; padding: 0;">
        @foreach ($trail as $idx => $crumb)
            <li style="display: inline-flex; align-items: center; gap: 0.375rem;">
                @if ($idx > 0)
                    <span aria-hidden="true">{{ $sep }}</span>
                @endif
                @if ($idx === count($trail) - 1)
                    <span aria-current="page" style="color: var(--cms-color-text, #0f172a); font-weight: 600;">{{ $crumb['label'] }}</span>
                @else
                    <a href="{{ $crumb['url'] }}" style="color: inherit; text-decoration: none;">{{ $crumb['label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@if (! ($editorMode ?? false) && $ldItems !== [])
    <script type="application/ld+json">{!! $jsonLd !!}</script>
@endif
