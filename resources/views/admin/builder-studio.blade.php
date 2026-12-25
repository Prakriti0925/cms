<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $page->title }} — Visual Builder</title>
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('theme') || 'system';
                var isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) document.documentElement.classList.add('dark');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/builder/main.ts'])
</head>
<body class="h-full bg-gray-50 text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100" style="margin: 0; padding: 0.75rem 1rem; box-sizing: border-box;">
    <script type="application/json" id="cms-vue-builder-bootstrap">{!! json_encode($bootstrapPayload, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <div
        id="cms-vue-builder-root"
        data-bootstrap-url="{{ $bootstrapUrl }}"
        data-csrf-token="{{ csrf_token() }}"
        style="width: 100%; min-height: calc(100vh - 1.5rem);"
    ></div>
</body>
</html>
