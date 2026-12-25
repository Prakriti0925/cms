<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CMS Marketplace')</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #070b17;
            --panel: #0f172a;
            --panel-2: #131d35;
            --border: rgba(148, 163, 184, 0.18);
            --text: #f8fafc;
            --muted: #94a3b8;
            --muted-2: #64748b;
            --accent: #fbbf24;
            --accent-2: #a78bfa;
            --green: #34d399;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--text);
            background:
                radial-gradient(900px 500px at 10% -10%, rgba(167, 139, 250, .18), transparent 60%),
                radial-gradient(800px 500px at 90% 0%, rgba(251, 191, 36, .12), transparent 55%),
                var(--bg);
        }
        a { color: inherit; text-decoration: none; }
        img { max-width: 100%; display: block; }
        .container { width: min(1180px, calc(100% - 48px)); margin: 0 auto; }
        .site-header {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(7, 11, 23, .82);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(18px);
        }
        .nav { min-height: 70px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: -.02em; }
        .brand-mark {
            width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center;
            background: linear-gradient(135deg, var(--accent), #fb7185 70%);
            color: #1c1917; font-weight: 900; font-size: 15px;
            box-shadow: 0 0 28px rgba(251, 191, 36, .25);
        }
        .brand span:last-child { color: var(--muted); font-weight: 600; }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a { padding: 8px 12px; border-radius: 999px; color: #cbd5e1; font-size: 14px; transition: .18s ease; }
        .nav-links a:hover { color: var(--text); background: rgba(148, 163, 184, .12); }
        .hero { padding: 78px 0 40px; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--accent); font-size: 12px; font-weight: 800;
            text-transform: uppercase; letter-spacing: .16em;
        }
        .eyebrow::before { content: ""; width: 22px; height: 1px; background: var(--accent); opacity: .8; }
        .hero h1 {
            max-width: 820px; margin: 18px 0 18px;
            font-size: clamp(42px, 6.2vw, 76px); line-height: .98; letter-spacing: -.055em;
        }
        .hero h1 em { color: var(--accent); font-style: normal; }
        .hero-copy { max-width: 650px; color: var(--muted); line-height: 1.7; font-size: 17px; }
        .hero-meta { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 26px; }
        .chip {
            display: inline-flex; align-items: center; gap: 7px;
            color: #cbd5e1; font-size: 12px; padding: 7px 11px;
            border: 1px solid var(--border); border-radius: 999px;
            background: rgba(15, 23, 42, .55);
        }
        .chip strong { color: var(--text); }
        .section { padding: 34px 0 64px; }
        .section-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        .section-heading h2 { margin: 0; font-size: 24px; letter-spacing: -.03em; }
        .section-heading p { margin: 6px 0 0; color: var(--muted); font-size: 14px; }
        .count { color: var(--muted); font-size: 13px; }
        .product-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .product-card {
            display: flex; flex-direction: column; overflow: hidden;
            border: 1px solid var(--border); border-radius: 20px;
            background: linear-gradient(180deg, rgba(19, 29, 53, .92), rgba(15, 23, 42, .92));
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
        }
        .product-card:hover {
            transform: translateY(-3px);
            border-color: rgba(251, 191, 36, .34);
            box-shadow: 0 22px 60px rgba(0, 0, 0, .28);
        }
        .product-card-body { padding: 18px; display: flex; flex-direction: column; flex: 1; }
        .product-top { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
        .pill {
            display: inline-flex; align-items: center; padding: 5px 8px; border-radius: 999px;
            border: 1px solid var(--border); color: var(--muted); font-size: 10px;
            font-weight: 800; text-transform: uppercase; letter-spacing: .09em;
        }
        .pill.type { color: var(--accent); border-color: rgba(251, 191, 36, .28); }
        .product-card h3 { margin: 0; font-size: 20px; letter-spacing: -.03em; }
        .product-summary { color: var(--muted); font-size: 14px; line-height: 1.6; margin: 9px 0 18px; flex: 1; }
        .product-footer { display: flex; align-items: end; justify-content: space-between; gap: 12px; padding-top: 14px; border-top: 1px solid var(--border); }
        .price-label { color: var(--muted-2); text-transform: uppercase; letter-spacing: .12em; font-size: 9px; font-weight: 800; }
        .price { margin-top: 2px; font-size: 22px; font-weight: 800; letter-spacing: -.04em; }
        .price small { color: var(--muted); font-size: 12px; font-weight: 500; }
        .card-cta { color: #fde68a; font-size: 12px; font-weight: 800; }
        .preview {
            position: relative; aspect-ratio: 16 / 10; overflow: hidden;
            border-bottom: 1px solid var(--border);
            background: linear-gradient(135deg, var(--tone-a, #312e81), var(--tone-b, #0f172a));
        }
        .preview.tone-1 { --tone-a: #3730a3; --tone-b: #0f172a; --tone-c: #fbbf24; }
        .preview.tone-2 { --tone-a: #0e7490; --tone-b: #111827; --tone-c: #67e8f9; }
        .preview.tone-3 { --tone-a: #7c2d12; --tone-b: #1c1917; --tone-c: #fdba74; }
        .preview.tone-4 { --tone-a: #4c1d95; --tone-b: #111827; --tone-c: #c4b5fd; }
        .preview.tone-5 { --tone-a: #065f46; --tone-b: #0f172a; --tone-c: #6ee7b7; }
        .preview-window {
            position: absolute; inset: 13% 9%; border-radius: 10px; overflow: hidden;
            background: rgba(2, 6, 23, .82); border: 1px solid rgba(255, 255, 255, .12);
            box-shadow: 0 16px 50px rgba(0, 0, 0, .35);
        }
        .preview-chrome { height: 20px; display: flex; align-items: center; gap: 4px; padding: 0 8px; background: rgba(15, 23, 42, .95); border-bottom: 1px solid rgba(148, 163, 184, .12); }
        .preview-chrome i { width: 4px; height: 4px; border-radius: 99px; background: rgba(148, 163, 184, .55); }
        .preview-page { padding: 12px 13px; }
        .preview-nav { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .preview-nav b { font-size: 7px; color: #e2e8f0; letter-spacing: .01em; }
        .preview-links { display: flex; gap: 4px; }
        .preview-links span { width: 13px; height: 3px; border-radius: 99px; background: rgba(148, 163, 184, .35); }
        .preview-hero { padding: 12px; border-radius: 7px; background: linear-gradient(135deg, rgba(255, 255, 255, .1), rgba(255, 255, 255, .02)); }
        .preview-hero small { display: block; font-size: 5px; letter-spacing: .12em; text-transform: uppercase; color: var(--tone-c); margin-bottom: 6px; font-weight: 800; }
        .preview-hero strong { display: block; max-width: 92%; color: #fff; font-size: 13px; line-height: 1.05; letter-spacing: -.03em; }
        .preview-action { margin-top: 9px; width: 44px; height: 12px; border-radius: 4px; background: var(--tone-c); }
        .preview-tiles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 5px; margin-top: 7px; }
        .preview-tiles span { height: 22px; border-radius: 4px; background: rgba(255, 255, 255, .09); border: 1px solid rgba(255, 255, 255, .06); }
        .preview.tone-2 .preview-hero { background: linear-gradient(135deg, rgba(103, 232, 249, .12), rgba(255, 255, 255, .02)); }
        .preview.tone-4 .preview-hero { background: linear-gradient(135deg, rgba(196, 181, 253, .12), rgba(255, 255, 255, .02)); }
        .preview-badge {
            position: absolute; right: 12px; bottom: 12px; padding: 5px 8px; border-radius: 999px;
            background: rgba(2, 6, 23, .65); border: 1px solid rgba(255, 255, 255, .14);
            color: #e2e8f0; font-size: 9px; font-weight: 700; backdrop-filter: blur(8px);
        }
        .detail-hero { padding: 32px 0 42px; }
        .crumbs { display: flex; flex-wrap: wrap; gap: 8px; color: var(--muted-2); font-size: 13px; margin-bottom: 24px; }
        .crumbs a:hover { color: var(--text); }
        .detail-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(290px, .8fr); gap: 28px; align-items: start; }
        .detail-title { margin: 14px 0 12px; font-size: clamp(36px, 5vw, 58px); line-height: 1.02; letter-spacing: -.055em; }
        .detail-summary { max-width: 670px; color: #cbd5e1; font-size: 17px; line-height: 1.7; margin: 0; }
        .detail-preview .preview { border: 1px solid var(--border); border-radius: 20px; aspect-ratio: 16 / 9; }
        .detail-preview .preview-window { inset: 10% 8%; }
        .detail-panel { margin-top: 20px; border: 1px solid var(--border); border-radius: 18px; background: rgba(15, 23, 42, .66); padding: 22px; }
        .detail-panel h2 { margin: 0 0 12px; font-size: 18px; letter-spacing: -.02em; }
        .detail-panel p { margin: 0; color: var(--muted); line-height: 1.75; }
        .feature-list { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
        .feature-list li { display: flex; gap: 11px; align-items: flex-start; color: #cbd5e1; font-size: 14px; line-height: 1.5; }
        .check { flex: 0 0 auto; width: 20px; height: 20px; border-radius: 99px; display: grid; place-items: center; background: rgba(52, 211, 153, .13); color: var(--green); font-size: 12px; font-weight: 900; }
        .purchase-card {
            position: sticky; top: 92px; border: 1px solid rgba(251, 191, 36, .25); border-radius: 22px;
            background: linear-gradient(160deg, rgba(30, 27, 75, .65), rgba(15, 23, 42, .95));
            padding: 24px; box-shadow: 0 24px 80px rgba(0, 0, 0, .25);
        }
        .purchase-card .kicker { color: var(--accent); font-size: 10px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .purchase-price { margin: 12px 0 2px; font-size: 44px; font-weight: 850; letter-spacing: -.06em; }
        .purchase-price small { color: var(--muted); font-size: 14px; font-weight: 500; letter-spacing: 0; }
        .purchase-note { color: var(--muted); font-size: 13px; line-height: 1.6; margin: 0 0 18px; }
        .button-primary {
            display: flex; align-items: center; justify-content: center; width: 100%;
            min-height: 46px; border-radius: 12px; background: var(--accent); color: #1c1917;
            font-size: 14px; font-weight: 800; transition: .18s ease;
        }
        .button-primary:hover { background: #fcd34d; transform: translateY(-1px); }
        .button-note { text-align: center; color: var(--muted-2); font-size: 11px; margin-top: 10px; }
        .purchase-card .meta { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--border); display: grid; gap: 10px; }
        .meta-row { display: flex; justify-content: space-between; gap: 10px; font-size: 12px; color: var(--muted); }
        .meta-row strong { color: #e2e8f0; font-weight: 600; text-align: right; }
        .history { margin-top: 20px; border: 1px solid var(--border); border-radius: 18px; background: rgba(15, 23, 42, .66); padding: 22px; }
        .history h2 { margin: 0 0 16px; font-size: 18px; }
        .release { display: grid; grid-template-columns: 90px 1fr; gap: 14px; padding: 14px 0; border-top: 1px solid var(--border); }
        .release:first-of-type { border-top: 0; padding-top: 0; }
        .release-version { color: var(--accent); font-size: 13px; font-weight: 800; }
        .release-date { display: block; color: var(--muted-2); font-size: 11px; font-weight: 500; margin-top: 4px; }
        .release p { margin: 0; color: var(--muted); line-height: 1.65; font-size: 14px; }
        .empty { padding: 64px 24px; text-align: center; color: var(--muted); border: 1px dashed var(--border); border-radius: 20px; }
        .site-footer { border-top: 1px solid var(--border); padding: 32px 0 42px; color: var(--muted-2); font-size: 13px; }
        .footer-inner { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; }
        @media (max-width: 960px) {
            .product-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .detail-grid { grid-template-columns: 1fr; }
            .purchase-card { position: static; }
        }
        @media (max-width: 640px) {
            .container { width: min(100% - 28px, 1180px); }
            .hero { padding-top: 52px; }
            .product-grid { grid-template-columns: 1fr; }
            .nav-links a { padding: 7px 8px; font-size: 12px; }
            .brand span:last-child { display: none; }
            .release { grid-template-columns: 1fr; gap: 4px; }
        }
    </style>
    @if (request()->boolean('embed'))
        <style>
            .site-header, .site-footer { display: none; }
            .hero { padding-top: 34px; }
            .detail-hero { padding-top: 20px; }
        </style>
    @endif
    @stack('head')
</head>
<body>
    @unless (request()->boolean('embed'))
    <header class="site-header">
        <div class="container nav">
            <a class="brand" href="{{ route('catalog.index') }}">
                <span class="brand-mark">C</span>
                <span>CMS <span>Marketplace</span></span>
            </a>
            <nav class="nav-links" aria-label="Marketplace navigation">
                <a href="{{ route('catalog.index') }}">Catalog</a>
                <a href="{{ route('catalog.index') }}#products">All products</a>
            </nav>
        </div>
    </header>
    @endunless

    @yield('content')

    @unless (request()->boolean('embed'))
    <footer class="site-footer">
        <div class="container footer-inner">
            <span>CMS Marketplace — templates, blocks, themes and extensions for modern publishing teams.</span>
            <span>Secure licensing · Instant access</span>
        </div>
    </footer>
    @endunless
</body>
</html>
