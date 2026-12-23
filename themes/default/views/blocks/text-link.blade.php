@php
    $label = (string) ($data['label'] ?? 'Learn more');
    $url = (string) ($data['url'] ?? '#');
    $newTab = (bool) ($data['open_in_new_tab'] ?? false);
    $rels = [];
    if ($newTab) {
        $rels[] = 'noopener';
        $rels[] = 'noreferrer';
    }
    if (! empty($data['nofollow'])) {
        $rels[] = 'nofollow';
    }
    if (! empty($data['sponsored'])) {
        $rels[] = 'sponsored';
    }
    $relAttr = implode(' ', array_unique($rels));
    $iconSvg = \App\PageBuilder\Blocks\SvgBlock::sanitizeSvg((string) ($data['icon_svg'] ?? ''));
    $isEditor = (bool) ($editorMode ?? false);
@endphp

<div class="cms-block cms-block--text-link" style="display: inline-block;">
    <a
        href="{{ $url }}"
        @if ($newTab) target="_blank" @endif
        @if ($relAttr !== '') rel="{{ $relAttr }}" @endif
        style="display: inline-flex; align-items: center; gap: 0.375rem; color: var(--cms-color-primary, #1d4ed8); text-decoration: underline; font-weight: 500;"
    >
        @if ($iconSvg !== '')
            <span style="display: inline-flex; width: 1rem; height: 1rem;">{!! $iconSvg !!}</span>
        @endif
        <span @if ($isEditor) data-cms-editable="label" data-cms-editable-type="text" @endif>{{ $label }}</span>
    </a>
</div>
