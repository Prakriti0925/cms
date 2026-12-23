@php
    $plans = is_array($data['plans'] ?? null) ? $data['plans'] : [];
    $currency = (string) ($data['currency'] ?? '$');
    $showToggle = (bool) ($data['show_billing_toggle'] ?? true);
@endphp

<section class="cms-block cms-block--pricing-table" x-data="{ annual: false }" style="margin: 1.5rem 0;">
    @if ($showToggle)
        <div style="display: flex; justify-content: center; gap: 0.5rem; margin-bottom: 1.5rem;">
            <button type="button" @click="annual = false" :style="!annual ? 'background: var(--cms-color-primary, #1d4ed8); color: #fff;' : 'background: transparent;'" style="padding: 0.4rem 0.9rem; border: 1px solid var(--cms-color-border, #cbd5e1); border-radius: 9999px; cursor: pointer; font-weight: 600;">Monthly</button>
            <button type="button" @click="annual = true" :style="annual ? 'background: var(--cms-color-primary, #1d4ed8); color: #fff;' : 'background: transparent;'" style="padding: 0.4rem 0.9rem; border: 1px solid var(--cms-color-border, #cbd5e1); border-radius: 9999px; cursor: pointer; font-weight: 600;">Annual</button>
        </div>
    @endif

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem;">
        @foreach ($plans as $plan)
            <div style="border: {{ ! empty($plan['popular']) ? '2px solid var(--cms-color-primary, #1d4ed8)' : '1px solid var(--cms-color-border, #e2e8f0)' }}; border-radius: var(--cms-radius, 0.5rem); padding: 1.5rem; background: var(--cms-color-surface, #fff);">
                @if (! empty($plan['popular']))
                    <span style="display: inline-block; background: var(--cms-color-primary, #1d4ed8); color: #fff; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 9999px; margin-bottom: 0.5rem;">POPULAR</span>
                @endif
                <h3 style="margin: 0 0 0.5rem;">{{ $plan['name'] ?? 'Plan' }}</h3>
                <div style="font-size: 2rem; font-weight: 800; margin-bottom: 1rem;">
                    <span>{{ $currency }}</span><span x-text="annual ? '{{ $plan['annual_price'] ?? $plan['monthly_price'] ?? '0' }}' : '{{ $plan['monthly_price'] ?? '0' }}'">{{ $plan['monthly_price'] ?? '0' }}</span><span style="font-size: 0.875rem; font-weight: 400; color: var(--cms-color-muted, #64748b);">/mo</span>
                </div>
                <ul style="list-style: none; padding: 0; margin: 0 0 1.25rem; display: flex; flex-direction: column; gap: 0.4rem; font-size: 0.875rem;">
                    @foreach (($plan['features'] ?? []) as $feat)
                        <li>&#10003; {{ $feat }}</li>
                    @endforeach
                </ul>
                @if (! empty($plan['cta_label']))
                    <a href="{{ $plan['cta_url'] ?? '#' }}" style="display: block; text-align: center; padding: 0.6rem 1rem; background: var(--cms-color-primary, #1d4ed8); color: #fff; border-radius: 0.375rem; text-decoration: none; font-weight: 600;">{{ $plan['cta_label'] }}</a>
                @endif
            </div>
        @endforeach
    </div>
</section>
