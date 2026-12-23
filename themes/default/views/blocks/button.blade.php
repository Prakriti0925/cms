@php
    $label = (string) ($data['label'] ?? 'Click Here');
    $url = (string) ($data['url'] ?? '#');
    $variant = (string) ($data['variant'] ?? 'primary');
    $newTab = (bool) ($data['open_in_new_tab'] ?? false);
    $isEditor = (bool) ($editorMode ?? false);
    $inLinkContext = (bool) ($context['inside_link'] ?? false);

    $btnStyle = match ($variant) {
        'secondary' => 'background: var(--cms-color-surface, #f1f5f9); color: var(--cms-color-text, #0f172a); border: 1px solid var(--cms-color-border, #cbd5e1);',
        'outline' => 'background: transparent; color: var(--cms-color-primary, #1d4ed8); border: 1px solid var(--cms-color-primary, #1d4ed8);',
        default => 'background: var(--cms-color-primary, #1d4ed8); color: var(--cms-color-primary-contrast, #ffffff); border: 1px solid transparent;',
    };
@endphp

<div class="cms-block cms-block--button" style="margin: 0.5rem 0;">
    @if ($inLinkContext)
        <span style="display: inline-block; padding: 0.6rem 1.25rem; border-radius: var(--cms-radius, 0.375rem); font-weight: 600; {{ $btnStyle }}" @if ($isEditor) data-cms-editable="label" data-cms-editable-type="text" @endif>{{ $label }}</span>
    @else
        <a href="{{ $url }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif style="display: inline-block; padding: 0.6rem 1.25rem; border-radius: var(--cms-radius, 0.375rem); font-weight: 600; text-decoration: none; {{ $btnStyle }}" @if ($isEditor) data-cms-editable="label" data-cms-editable-type="text" @endif>{{ $label }}</a>
    @endif
</div>
