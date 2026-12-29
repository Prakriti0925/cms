<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    cssText: string;
    blockId: string;
}>();

const search = ref('');
const copied = ref(false);

const filteredLines = computed(() => {
    const q = search.value.trim().toLowerCase();
    const lines = (props.cssText || '').split('\n');
    if (!q) return lines;
    return lines.filter((line) => line.toLowerCase().includes(q));
});

async function copyAll(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.cssText || '');
        copied.value = true;
        setTimeout(() => (copied.value = false), 1500);
    } catch {
        // Fallback no-op when clipboard is restricted
    }
}
</script>

<template>
    <div data-generated-css-panel="true" class="space-y-2 text-[11px]">
        <div class="flex items-center gap-1.5">
            <input
                v-model="search"
                type="search"
                placeholder="Search compiled CSS..."
                data-generated-css-search="true"
                class="flex-1 rounded border border-gray-300 bg-white px-2 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-900"
            />
            <button
                type="button"
                data-generated-css-copy="true"
                @click="copyAll"
                class="rounded border border-gray-300 px-2 py-1 text-[10px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
            >
                {{ copied ? 'Copied' : 'Copy CSS' }}
            </button>
        </div>

        <pre
            data-generated-css-code="true"
            class="max-h-72 overflow-auto rounded-lg border border-gray-200 bg-gray-950 p-2.5 font-mono text-[10px] leading-relaxed text-emerald-300 dark:border-gray-700"
        ><code>{{ filteredLines.join('\n') || '/* No compiled CSS rules found for this block yet. */' }}</code></pre>
    </div>
</template>
