{{-- Extension packages can opt any block view into inline editing by adding data-cms-editable="{field}" data-cms-editable-type="text|richtext" when ($editorMode ?? false) is true. --}}
@php
    $tag = in_array($data['level'] ?? 'h2', ['h1', 'h2', 'h3'], true) ? $data['level'] : 'h2';
    $isEditor = (bool) ($editorMode ?? false);
@endphp

<div class="cms-block cms-block--heading" style="margin: 1rem 0;">
    <{{ $tag }} style="margin: 0;" @if ($isEditor) data-cms-editable="heading" data-cms-editable-type="text" @endif>{{ $data['heading'] ?? '' }}</{{ $tag }}>
</div>
