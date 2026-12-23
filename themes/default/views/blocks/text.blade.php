@php
    $isEditor = (bool) ($editorMode ?? false);
@endphp
<section class="cms-block cms-block--text" style="padding: 1.5rem 0;">
    @if (! empty($data['heading']) || $isEditor)
        @if (! empty($data['heading']))
            <h2 style="font-size: 1.5rem; margin-bottom: 0.75rem;" @if ($isEditor) data-cms-editable="heading" data-cms-editable-type="text" @endif>{{ $data['heading'] }}</h2>
        @endif
    @endif
    @if (! empty($data['body']) || $isEditor)
        <div style="max-width: 48rem;" @if ($isEditor) data-cms-editable="body" data-cms-editable-type="richtext" @endif>
            {!! \App\Filament\Pages\VisualPageBuilder::sanitizeRichText((string) ($data['body'] ?? '')) !!}
        </div>
    @endif
</section>
