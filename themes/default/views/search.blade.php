@extends('theme::layouts.app')

@section('title', $query !== '' ? 'Search: '.$query : 'Search')

@section('content')
    @if (! empty($renderedTemplate))
        {!! $renderedTemplate !!}
    @else
        <section class="cms-search">
            <h1>Search</h1>
            <form method="GET" action="{{ route('search') }}" style="margin-bottom: 1.5rem; display: flex; gap: 0.5rem;">
                <input type="search" name="q" value="{{ $query }}" placeholder="Search pages & posts..." style="padding: 0.5rem 0.75rem; border: 1px solid var(--cms-color-border); border-radius: 0.375rem; flex: 1;" />
                <button type="submit" style="padding: 0.5rem 1rem; background: var(--cms-color-primary); color: var(--cms-color-primary-contrast); border: 0; border-radius: 0.375rem;">Search</button>
            </form>

            @if ($query !== '')
                @if ($pages->isNotEmpty())
                    <h2>Pages</h2>
                    <ul>
                        @foreach ($pages as $page)
                            <li><a href="{{ url($page->slug === 'home' ? '/' : '/'.$page->slug) }}">{{ $page->title }}</a></li>
                        @endforeach
                    </ul>
                @endif

                @if ($posts->isNotEmpty())
                    <h2>Posts</h2>
                    <ul>
                        @foreach ($posts as $post)
                            <li><a href="{{ url('/blog/'.$post->slug) }}">{{ $post->title }}</a></li>
                        @endforeach
                    </ul>
                    <div>{{ $posts->links() }}</div>
                @endif

                @if ($pages->isEmpty() && $posts->isEmpty())
                    <p>No results found for "{{ $query }}".</p>
                @endif
            @endif
        </section>
    @endif
@endsection
