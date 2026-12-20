@extends('theme::layouts.app')

@section('title', $page->meta_title ?: $page->title)

@if ($page->meta_description)
    @push('head')
        <meta name="description" content="{{ $page->meta_description }}">
    @endpush
@endif

@section('content')
    <article class="cms-page" data-page-slug="{{ $page->slug }}">
        {!! $renderedBlocks !!}
    </article>
@endsection
