<details class="cms-block cms-block--details" style="margin: 1rem 0; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.375rem); padding: 0.75rem 1rem;">
    <summary style="cursor: pointer; font-weight: 600;">{{ $data['summary'] ?? 'Details' }}</summary>
    <div style="margin-top: 0.75rem;">
        {!! \App\Filament\Pages\VisualPageBuilder::sanitizeRichText((string) ($data['body'] ?? '')) !!}
    </div>
</details>
