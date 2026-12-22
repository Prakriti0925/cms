<section class="cms-block cms-block--form" style="padding: 2rem; margin: 1.5rem 0; background: var(--cms-color-surface); border: 1px solid var(--cms-color-border); border-radius: var(--cms-radius, 0.5rem);">
    @if (! empty($data['heading']))
        <h2 style="margin-bottom: 0.5rem;">{{ $data['heading'] }}</h2>
    @endif
    @if (! empty($data['description']))
        <p style="color: var(--cms-color-muted); margin-bottom: 1.25rem;">{{ $data['description'] }}</p>
    @endif

    <form method="POST" action="{{ route('forms.submit', ['formKey' => $data['form_key'] ?? 'contact']) }}" style="display: grid; gap: 0.75rem; max-width: 32rem;">
        @csrf
        <input type="text" name="_hp_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position: absolute; left: -9999px;" />
        @if (! empty($context['page']?->id))
            <input type="hidden" name="page_id" value="{{ $context['page']->id }}" />
        @endif

        <label>
            <span style="display: block; font-size: 0.875rem; font-weight: 600;">Name</span>
            <input type="text" name="name" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--cms-color-border); border-radius: 0.375rem;" />
        </label>

        <label>
            <span style="display: block; font-size: 0.875rem; font-weight: 600;">Email</span>
            <input type="email" name="email" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--cms-color-border); border-radius: 0.375rem;" />
        </label>

        <label>
            <span style="display: block; font-size: 0.875rem; font-weight: 600;">Message</span>
            <textarea name="message" rows="4" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--cms-color-border); border-radius: 0.375rem;"></textarea>
        </label>

        <div>
            <button type="submit" style="padding: 0.65rem 1.25rem; background: var(--cms-color-primary); color: var(--cms-color-primary-contrast); border: 0; border-radius: var(--cms-radius, 0.375rem); font-weight: 600; cursor: pointer;">
                {{ $data['submit_label'] ?? 'Send Message' }}
            </button>
        </div>
    </form>
</section>
