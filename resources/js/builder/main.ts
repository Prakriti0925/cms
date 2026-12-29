import { createApp } from 'vue';
import './builderTheme.css';
import BuilderApp from './BuilderApp.vue';

function mountBuilder(): void {
    const el = document.getElementById('cms-vue-builder-root');
    if (!el || el.dataset.mounted === 'true') {
        return;
    }

    const bootstrapUrl = el.dataset.bootstrapUrl ?? '';
    const csrfToken =
        el.dataset.csrfToken ||
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ||
        '';

    let initialBootstrap: unknown = null;
    const inlineScript = document.getElementById('cms-vue-builder-bootstrap');
    if (inlineScript?.textContent) {
        try {
            initialBootstrap = JSON.parse(inlineScript.textContent);
        } catch {
            initialBootstrap = null;
        }
    }

    if (!bootstrapUrl && !initialBootstrap) {
        return;
    }

    el.dataset.mounted = 'true';
    createApp(BuilderApp, { bootstrapUrl, csrfToken, initialBootstrap }).mount(el);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountBuilder);
} else {
    mountBuilder();
}
