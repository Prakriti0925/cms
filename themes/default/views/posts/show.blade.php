@extends('theme::layouts.app')

@section('title', $post->meta_title ?: $post->title)

@section('content')
    @if (! empty($renderedTemplate))
        {!! $renderedTemplate !!}
    @else
        <article class="cms-single-post">
            <h1>{{ $post->title }}</h1>
            <p style="font-size: 0.875rem; color: var(--cms-color-muted);">
                By {{ $post->author?->name ?? 'Editorial' }}
                @if ($post->published_at)
                    &middot; {{ $post->published_at->toFormattedDateString() }}
                @endif
            </p>
            <div style="margin-top: 1.5rem;">
                {!! \App\Filament\Pages\VisualPageBuilder::sanitizeRichText((string) ($post->body ?? '')) !!}
            </div>
        </article>
    @endif
@endsection
