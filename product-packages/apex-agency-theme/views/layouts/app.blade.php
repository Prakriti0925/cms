<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Apex Agency'))</title>
    <style>
        :root {
            --cms-logo-height: 2.5rem;
            --cms-color-primary: #0f766e;
            --cms-color-primary-contrast: #ffffff;
            --cms-color-bg: #ffffff;
            --cms-color-surface: #f0fdfa;
            --cms-color-border: #ccfbf1;
            --cms-color-text: #0f172a;
            --cms-color-muted: #475569;
            --cms-font-sans: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            --cms-font-heading: Georgia, serif;
        }
        .skip-link { position: absolute; left: -9999px; }
        .skip-link:focus { position: fixed; top: 1rem; left: 1rem; z-index: 100; padding: 0.5rem 0.75rem; background: var(--cms-color-primary); color: var(--cms-color-primary-contrast); border-radius: 0.375rem; }
        a:focus-visible, button:focus-visible { outline: 2px solid var(--cms-color-primary); outline-offset: 2px; }
        body { margin: 0; font-family: var(--cms-font-sans); color: var(--cms-color-text); background: var(--cms-color-bg); }
        h1, h2, h3 { font-family: var(--cms-font-heading); }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>
    <header role="banner" style="background: var(--cms-color-surface); border-bottom: 1px solid var(--cms-color-border); padding: 1rem 1.5rem;">
        <nav aria-label="Primary Navigation">
            <a href="{{ url('/') }}">{{ config('app.name', 'Apex Agency') }}</a>
        </nav>
    </header>
    <main id="main-content" style="max-width: 72rem; margin: 0 auto; padding: 2rem 1.5rem;">
        @yield('content')
    </main>
    <footer role="contentinfo" style="border-top: 1px solid var(--cms-color-border); padding: 1.5rem; color: var(--cms-color-muted);">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'Apex Agency') }}</p>
    </footer>
</body>
</html>
