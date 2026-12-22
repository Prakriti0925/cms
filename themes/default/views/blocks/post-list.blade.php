@php
    $limit = max(1, min(12, (int) ($data['limit'] ?? 3)));
    $posts = \Illuminate\Support\Facades\Schema::hasTable('posts')
        ? \App\Content\Models\Post::query()->published()->latest('published_at')->limit($limit)->get()
        : collect();
@endphp

<section class="cms-block cms-block--post-list" style="margin: 1.5rem 0;">
    @if (! empty($data['heading']))
        <h2 style="margin-bottom: 1rem;">{{ $data['heading'] }}</h2>
    @endif
    <div style="display: grid; gap: 1rem;">
        @forelse ($posts as $post)
            <article style="padding: 1rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.375rem);">
                <h3 style="margin: 0 0 0.25rem;">{{ $post->title }}</h3>
                @if ($post->excerpt)
                    <p style="margin: 0; color: var(--cms-color-muted, #64748b); font-size: 0.9375rem;">{{ $post->excerpt }}</p>
                @endif
            </article>
        @empty
            <p style="color: var(--cms-color-muted, #64748b);">No published posts yet.</p>
        @endforelse
    </div>
</section>
