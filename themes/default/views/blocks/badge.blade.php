@php
    $tag = in_array($data['tag'] ?? 'span', ['span', 'div', 'a'], true) ? $data['tag'] : 'span';
    $text = (string) ($data['text'] ?? 'Badge');
    $url = (string) ($data['url'] ?? '');
    if ($tag === 'a' && $url === '') {
        $tag = 'span';
    }
    $variant = (string) ($data['variant'] ?? 'primary');
    $iconSvg = \App\PageBuilder\Blocks\SvgBlock::sanitizeSvg((string) ($data['icon_svg'] ?? ''));
    $iconPos = ($data['icon_position'] ?? 'left') === 'right' ? 'right' : 'left';
    $isEditor = (bool) ($editorMode ?? false);

    $style = match ($variant) {
        'surface' => 'background: var(--cms-color-surface, #f1f5f9); color: var(--cms-color-text, #0f172a); border: 1px solid var(--cms-color-border, #e2e8f0);',
        'accent' => 'background: var(--cms-color-accent, #d97706); color: #ffffff; border: 1px solid transparent;',
        'outline' => 'background: transparent; color: var(--cms-color-primary, #1d4ed8); border: 1px solid var(--cms-color-primary, #1d4ed8);',
        default => 'background: var(--cms-color-primary, #1d4ed8); color: var(--cms-color-primary-contrast, #ffffff); border: 1px solid transparent;',
    };
@endphp

<{{ $tag }}
    @if ($tag === 'a') href="{{ $url }}" @endif
    class="cms-block cms-block--badge"
    style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; text-decoration: none; {{ $style }}"
>
    @if ($iconSvg !== '' && $iconPos === 'left')
        <span style="display: inline-flex; width: 0.875rem; height: 0.875rem;">{!! $iconSvg !!}</span>
    @endif
    <span @if ($isEditor) data-cms-editable="text" data-cms-editable-type="text" @endif>{{ $text }}</span>
    @if ($iconSvg !== '' && $iconPos === 'right')
        <span style="display: inline-flex; width: 0.875rem; height: 0.875rem;">{!! $iconSvg !!}</span>
    @endif
</{{ $tag }}>
