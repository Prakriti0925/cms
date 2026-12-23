@extends('theme::layouts.app')

@section('title', $title ?? 'Blog')

@section('content')
    @if (! empty($renderedTemplate))
        {!! $renderedTemplate !!}
    @else
        <section class="cms-archive">
            <h1>{{ $title ?? 'Blog' }}</h1>
            @forelse ($posts as $post)
                <article style="margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--cms-color-border);">
                    <h2 style="margin-bottom: 0.25rem;">
                        <a href="{{ url('/blog/'.$post->slug) }}" style="color: var(--cms-color-text); text-decoration: none;">{{ $post->title }}</a>
                    </h2>
                    @if (! empty($post->excerpt))
                        <p style="color: var(--cms-color-muted);">{{ $post->excerpt }}</p>
                    @endif
                </article>
            @empty
                <p>No posts published yet.</p>
            @endforelse
            <div>{{ $posts->links() }}</div>
        </section>
    @endif
@endsection
