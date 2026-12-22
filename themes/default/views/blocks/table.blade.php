@php
    $headers = is_array($data['headers'] ?? null) ? $data['headers'] : [];
    $rows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
@endphp

<div class="cms-block cms-block--table" style="margin: 1.25rem 0; overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 0.9375rem;">
        @if ($headers !== [])
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th style="border: 1px solid var(--cms-color-border, #e2e8f0); padding: 0.625rem 0.75rem; text-align: left; background: var(--cms-color-surface, #f8fafc);">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            @foreach ($rows as $row)
                @if (is_array($row))
                    <tr>
                        @foreach ($row as $cell)
                            <td style="border: 1px solid var(--cms-color-border, #e2e8f0); padding: 0.625rem 0.75rem;">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>
