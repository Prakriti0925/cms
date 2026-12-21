<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'CMS'))</title>
    <style>
        :root {
            /* Logo */
            --cms-logo-height: 2.25rem;
            --cms-logo-max-width: 12rem;

            /* Colors */
            --cms-color-primary: #1d4ed8;
            --cms-color-primary-contrast: #ffffff;
            --cms-color-bg: #ffffff;
            --cms-color-surface: #f8fafc;
            --cms-color-border: #e2e8f0;
            --cms-color-text: #0f172a;
            --cms-color-muted: #475569;

            /* Typography */
            --cms-font-sans: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --cms-font-heading: var(--cms-font-sans);
            --cms-font-size-base: 1rem;
            --cms-line-height-base: 1.65;
@foreach (($themeTokens ?? []) as $token => $value)
@if (is_string($token) && str_starts_with($token, '--cms-') && is_scalar($value))
            {{ $token }}: {{ $value }};
@endif
@endforeach
        }

        .skip-link {
            position: absolute;
            left: -9999px;
        }

        .skip-link:focus {
            position: fixed;
            top: 0.75rem;
            left: 0.75rem;
            z-index: 100;
            padding: 0.5rem 0.75rem;
            background: var(--cms-color-primary);
            color: var(--cms-color-primary-contrast);
            border-radius: 0.375rem;
            text-decoration: none;
            font-weight: 600;
        }

        a:focus-visible,
        button:focus-visible {
            outline: 2px solid var(--cms-color-primary);
            outline-offset: 2px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: var(--cms-font-sans);
            font-size: var(--cms-font-size-base);
            line-height: var(--cms-line-height-base);
            color: var(--cms-color-text);
            background-color: var(--cms-color-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--cms-font-heading);
            line-height: 1.25;
            margin-top: 0;
        }

        .cms-container {
            width: 100%;
            max-width: 72rem;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        .cms-header {
            border-bottom: 1px solid var(--cms-color-border);
            background-color: var(--cms-color-surface);
        }

        .cms-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 1rem 0;
        }

        .cms-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 700;
            font-size: 1.125rem;
            color: var(--cms-color-text);
            text-decoration: none;
        }

        .cms-brand img {
            height: var(--cms-logo-height);
            max-width: var(--cms-logo-max-width);
            width: auto;
        }

        .cms-nav {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        .cms-nav a {
            color: var(--cms-color-muted);
            text-decoration: none;
            font-weight: 500;
        }

        .cms-nav a:hover {
            color: var(--cms-color-primary);
        }

        .cms-main {
            flex: 1;
            padding: 2.5rem 0;
        }

        .cms-footer {
            border-top: 1px solid var(--cms-color-border);
            background-color: var(--cms-color-surface);
            color: var(--cms-color-muted);
            padding: 1.5rem 0;
            font-size: 0.875rem;
        }
    </style>
    @stack('head')
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <header class="cms-header" role="banner">
        <div class="cms-container cms-header-inner">
            <a href="{{ url('/') }}" class="cms-brand">
                <span>{{ config('app.name', 'CMS') }}</span>
            </a>
            <nav class="cms-nav" aria-label="Primary Navigation">
                @if (! empty($primaryMenu?->items))
                    @foreach ($primaryMenu->items as $item)
                        @if (is_array($item) && ! empty($item['label']) && ! empty($item['url']))
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                @else
                    <a href="{{ url('/') }}">Home</a>
                    <a href="{{ url('/admin') }}">Admin</a>
                @endif
            </nav>
        </div>
    </header>

    <main class="cms-main" id="main-content">
        <div class="cms-container">
            @yield('content')
        </div>
    </main>

    <footer class="cms-footer" role="contentinfo">
        <div class="cms-container" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
            <p style="margin: 0;">&copy; {{ date('Y') }} {{ config('app.name', 'CMS') }}. All rights reserved.</p>
            @if (! empty($footerMenu?->items))
                <nav class="cms-nav" aria-label="Footer Navigation">
                    @foreach ($footerMenu->items as $item)
                        @if (is_array($item) && ! empty($item['label']) && ! empty($item['url']))
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </nav>
            @endif
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
