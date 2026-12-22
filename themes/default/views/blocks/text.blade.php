<section class="cms-block cms-block--text" style="padding: 1.5rem 0;">
    @if (! empty($data['heading']))
        <h2 style="font-size: 1.5rem; margin-bottom: 0.75rem;">{{ $data['heading'] }}</h2>
    @endif
    @if (! empty($data['body']))
        <div style="max-width: 48rem;">
            {!! \App\Filament\Pages\VisualPageBuilder::sanitizeRichText((string) $data['body']) !!}
        </div>
    @endif
</section>
