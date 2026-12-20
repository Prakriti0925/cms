<section class="cms-block cms-block--missing" data-block-type="{{ $type }}" data-schema-version="{{ $schemaVersion }}">
    @if (config('app.debug'))
        <p role="alert">
            Missing page builder block: <code>{{ $type }}</code> (schema v{{ $schemaVersion }}).
        </p>
    @endif
</section>
