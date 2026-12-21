<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $product->name }} — CMS Marketplace</title>
</head>
<body>
    <main>
        <h1>{{ $product->name }}</h1>
        <p>{{ $product->description }}</p>
        <section>
            <h2>Version History &amp; Changelogs</h2>
            @foreach ($product->versions as $version)
                <article>
                    <h3>v{{ $version->version }}</h3>
                    <p>{{ $version->changelog }}</p>
                </article>
            @endforeach
        </section>
    </main>
</body>
</html>
