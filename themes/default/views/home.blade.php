@extends('theme::layouts.app')

@section('title', config('app.name', 'CMS'))

@section('content')
    <section aria-labelledby="welcome-heading">
        <h1 id="welcome-heading">{{ config('app.name', 'CMS') }}</h1>
        <p>Default theme layout is active and ready for Phase 1 content.</p>
    </section>
@endsection
