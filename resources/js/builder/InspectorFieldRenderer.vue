<script setup lang="ts">
import { ref } from 'vue';
import type { InspectorField } from './types';

defineOptions({ name: 'InspectorFieldRenderer' });

const props = defineProps<{
    field: InspectorField;
    modelValue: unknown;
    mediaUploadUrl: string;
    csrfToken: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: unknown): void;
}>();

const uploading = ref(false);
const uploadError = ref('');
const libraryOpen = ref(false);
const libraryLoading = ref(false);
const librarySearch = ref('');
const libraryItems = ref<Array<{ id: number; filename: string; url: string; alt: string }>>([]);
const richTextEl = ref<HTMLTextAreaElement | null>(null);
const linkPopoverOpen = ref(false);
const linkUrl = ref('https://');
const linkError = ref('');
let inputTimer: number | null = null;

const dynamicTags: Array<{ expr: string; label: string; description: string }> = [
    { expr: '{{ site.name }}', label: 'Site Name', description: 'Automatically inserts your website name' },
    { expr: '{{ page.title }}', label: 'Page Title', description: 'Automatically inserts the current page title' },
    { expr: '{{ author.name }}', label: 'Author Name', description: 'Automatically inserts the page author name' },
];

function detectedDynamicTags(val: unknown): Array<{ expr: string; label: string }> {
    const str = String(val ?? '');
    if (!str.includes('{{')) return [];
    return dynamicTags.filter((t) => str.includes(t.expr));
}

function emitDebounced(value: unknown): void {
    if (inputTimer !== null) window.clearTimeout(inputTimer);
    inputTimer = window.setTimeout(() => emit('update:modelValue', value), 220);
}

function emitImmediate(value: unknown): void {
    if (inputTimer !== null) {
        window.clearTimeout(inputTimer);
        inputTimer = null;
    }
    emit('update:modelValue', value);
}

function wrapSelection(before: string, after: string): void {
    const el = richTextEl.value;
    const current = String(props.modelValue ?? '');
    if (!el) {
        emitImmediate(current + before + after);
        return;
    }
    const start = el.selectionStart ?? current.length;
    const end = el.selectionEnd ?? current.length;
    const selected = current.slice(start, end) || 'text';
    const next = current.slice(0, start) + before + selected + after + current.slice(end);
    emitImmediate(next);
}

function insertLinkTag(): void {
    linkError.value = '';
    linkUrl.value = 'https://';
    linkPopoverOpen.value = !linkPopoverOpen.value;
}

function applyLinkTag(): void {
    const clean = linkUrl.value.trim();
    if (!clean || /^\s*(javascript|data|vbscript|file):/i.test(clean)) {
        linkError.value = 'Enter a safe http(s):// or /path URL.';
        return;
    }
    wrapSelection(`<a href="${clean}">`, '</a>');
    linkPopoverOpen.value = false;
    linkError.value = '';
}

function appendDynamicTag(tag: string): void {
    const current = String(props.modelValue ?? '');
    emitImmediate(current ? `${current} ${tag}` : tag);
}

async function fetchMediaLibrary(): Promise<void> {
    libraryLoading.value = true;
    try {
        const query = librarySearch.value.trim();
        const url = query
            ? `${props.mediaUploadUrl}?q=${encodeURIComponent(query)}`
            : props.mediaUploadUrl;
        const res = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (res.ok) {
            const data = (await res.json()) as { items?: Array<{ id: number; filename: string; url: string; alt: string }> };
            libraryItems.value = data.items ?? [];
        }
    } finally {
        libraryLoading.value = false;
    }
}

function toggleMediaLibrary(): void {
    libraryOpen.value = !libraryOpen.value;
    if (libraryOpen.value) {
        void fetchMediaLibrary();
    }
}

function repeaterItems(): Record<string, unknown>[] {
    return Array.isArray(props.modelValue)
        ? (props.modelValue as Record<string, unknown>[])
        : [];
}

function addRepeaterItem(): void {
    const schema = props.field.schema ?? [];
    const blank: Record<string, unknown> = {};
    for (const sub of schema) {
        blank[sub.name] = sub.type === 'toggle' ? false : sub.type === 'number' ? 0 : '';
    }
    emitImmediate([...repeaterItems(), blank]);
}

function removeRepeaterItem(index: number): void {
    const next = repeaterItems().filter((_, i) => i !== index);
    emitImmediate(next);
}

function moveRepeaterItem(index: number, delta: -1 | 1): void {
    const items = repeaterItems();
    const target = index + delta;
    if (target < 0 || target >= items.length) return;
    const next = [...items];
    const [moved] = next.splice(index, 1);
    next.splice(target, 0, moved);
    emitImmediate(next);
}

function duplicateRepeaterItem(index: number): void {
    const items = repeaterItems();
    const source = items[index];
    if (source === undefined) return;
    const copy = JSON.parse(JSON.stringify(source));
    const next = [...items];
    next.splice(index + 1, 0, copy);
    emitImmediate(next);
}

function updateRepeaterSubField(index: number, subName: string, value: unknown): void {
    const next = repeaterItems().map((item, i) => {
        if (i !== index) return item;
        if (Array.isArray(item)) {
            const copy = [...item];
            copy[Number(subName)] = value;
            return copy as unknown as Record<string, unknown>;
        }
        return { ...item, [subName]: value };
    });
    emitImmediate(next);
}

async function onFileChange(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    uploading.value = true;
    uploadError.value = '';
    try {
        const formData = new FormData();
        formData.append('file', file);

        const res = await fetch(props.mediaUploadUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': props.csrfToken,
            },
            body: formData,
        });

        if (!res.ok) {
            uploadError.value = `Upload failed (${res.status})`;
            return;
        }

        const data = (await res.json()) as { url: string };
        emitImmediate(data.url);
    } catch {
        uploadError.value = 'Network error while uploading';
    } finally {
        uploading.value = false;
        input.value = '';
    }
}
</script>

<template>
    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
        <div class="flex items-center justify-between gap-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ field.label }}</label>
            <div v-if="field.type === 'richtext'" class="inline-flex items-center gap-1">
                <button type="button" @click="wrapSelection('<strong>', '</strong>')" title="Bold" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] font-bold dark:border-gray-700">B</button>
                <button type="button" @click="wrapSelection('<em>', '</em>')" title="Italic" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] italic dark:border-gray-700">I</button>
                <button type="button" @click="insertLinkTag()" title="Insert Link" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700">Link</button>
            </div>
        </div>

        <div v-if="field.type === 'richtext' && linkPopoverOpen" class="space-y-1.5 rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800/80">
            <div class="flex items-center gap-1.5">
                <input
                    v-model="linkUrl"
                    type="url"
                    placeholder="https://example.com or /about"
                    @keydown.enter.prevent="applyLinkTag()"
                    @keydown.escape.prevent="linkPopoverOpen = false"
                    class="flex-1 rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-900"
                />
                <button type="button" @click="applyLinkTag()" class="rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">Apply</button>
                <button type="button" @click="linkPopoverOpen = false" class="rounded border border-gray-300 px-1.5 py-1 text-[10px] dark:border-gray-700">&times;</button>
            </div>
            <p v-if="linkError" role="alert" class="text-[10px] text-red-600 dark:text-red-400">{{ linkError }}</p>
        </div>

        <textarea
            v-if="field.type === 'textarea' || field.type === 'richtext'"
            ref="richTextEl"
            rows="3"
            :aria-label="field.label"
            :value="Array.isArray(modelValue) ? modelValue.join('\n') : String(modelValue ?? '')"
            :placeholder="field.placeholder ?? ''"
            @input="emitDebounced(($event.target as HTMLTextAreaElement).value)"
            @change="emitImmediate(($event.target as HTMLTextAreaElement).value)"
            style="padding: 0.5rem 0.75rem;"
            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
        ></textarea>

        <select
            v-else-if="field.type === 'select'"
            :aria-label="field.label"
            :value="String(modelValue ?? '')"
            @change="emitImmediate(($event.target as HTMLSelectElement).value)"
            style="padding: 0.5rem 0.75rem;"
            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
        >
            <option v-for="(lbl, val) in field.options ?? {}" :key="val" :value="val">{{ lbl }}</option>
        </select>

        <label v-else-if="field.type === 'toggle'" class="inline-flex items-center gap-2 text-xs">
            <input
                type="checkbox"
                :checked="Boolean(modelValue)"
                @change="emitImmediate(($event.target as HTMLInputElement).checked)"
                class="rounded border-gray-300"
            />
            <span>Enabled</span>
        </label>

        <div v-else-if="field.type === 'media'" class="space-y-1.5">
            <input
                type="text"
                :value="String(modelValue ?? '')"
                :placeholder="field.placeholder ?? 'https://... or /storage/...'"
                @input="emitDebounced(($event.target as HTMLInputElement).value)"
                @change="emitImmediate(($event.target as HTMLInputElement).value)"
                style="padding: 0.5rem 0.75rem;"
                class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
            />
            <div class="flex flex-wrap items-center gap-2">
                <label class="cursor-pointer rounded-lg bg-primary-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-primary-500">
                    {{ uploading ? 'Uploading...' : 'Upload Image' }}
                    <input type="file" accept="image/*" class="hidden" :disabled="uploading" @change="onFileChange" />
                </label>
                <button
                    type="button"
                    @click="toggleMediaLibrary()"
                    class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-[11px] font-semibold hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800"
                >
                    {{ libraryOpen ? 'Close Library' : 'Browse Library' }}
                </button>
                <span v-if="uploadError" class="text-[10px] text-red-500">{{ uploadError }}</span>
            </div>

            <div v-if="libraryOpen" class="space-y-2 rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800/60">
                <input
                    v-model="librarySearch"
                    @input="fetchMediaLibrary()"
                    type="search"
                    placeholder="Search media..."
                    class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-900"
                />
                <p v-if="libraryLoading" class="text-[11px] text-gray-400">Loading media...</p>
                <p v-else-if="libraryItems.length === 0" class="text-[11px] text-gray-400">No media files found.</p>
                <div v-else class="grid max-h-36 grid-cols-3 gap-1.5 overflow-y-auto">
                    <button
                        v-for="item in libraryItems"
                        :key="item.id"
                        type="button"
                        @click="emitImmediate(item.url); libraryOpen = false"
                        :title="item.filename"
                        class="overflow-hidden rounded border border-gray-200 hover:border-indigo-500 dark:border-gray-700"
                    >
                        <img :src="item.url" :alt="item.alt || item.filename" class="h-12 w-full object-cover" />
                    </button>
                </div>
            </div>

            <img
                v-if="typeof modelValue === 'string' && modelValue !== ''"
                :src="modelValue"
                alt="Preview"
                class="h-20 w-full rounded-lg border border-gray-200 object-cover dark:border-gray-700"
            />
        </div>

        <div v-else-if="field.type === 'repeater'" class="space-y-2">
            <div
                v-for="(item, idx) in repeaterItems()"
                :key="idx"
                class="space-y-2 rounded-lg border border-gray-200 bg-gray-50/70 p-2.5 dark:border-gray-700 dark:bg-gray-800/50"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item {{ idx + 1 }}</span>
                    <div class="inline-flex items-center gap-1">
                        <button
                            type="button"
                            :disabled="idx === 0"
                            @click="moveRepeaterItem(idx, -1)"
                            aria-label="Move item up"
                            title="Move up"
                            class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] font-semibold disabled:opacity-30 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                        >&uarr;</button>
                        <button
                            type="button"
                            :disabled="idx === repeaterItems().length - 1"
                            @click="moveRepeaterItem(idx, 1)"
                            aria-label="Move item down"
                            title="Move down"
                            class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] font-semibold disabled:opacity-30 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                        >&darr;</button>
                        <button
                            type="button"
                            @click="duplicateRepeaterItem(idx)"
                            aria-label="Duplicate item"
                            title="Duplicate"
                            class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                        >Copy</button>
                        <button
                            type="button"
                            @click="removeRepeaterItem(idx)"
                            aria-label="Remove item"
                            class="rounded px-1.5 py-0.5 text-[10px] font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950"
                        >
                            Remove
                        </button>
                    </div>
                </div>
                <InspectorFieldRenderer
                    v-for="sub in (field.schema ?? [])"
                    :key="sub.name"
                    :field="sub"
                    :model-value="item?.[sub.name]"
                    :media-upload-url="mediaUploadUrl"
                    :csrf-token="csrfToken"
                    @update:model-value="updateRepeaterSubField(idx, sub.name, $event)"
                />
            </div>
            <button
                type="button"
                @click="addRepeaterItem()"
                class="w-full rounded-lg border border-dashed border-gray-300 py-1.5 text-[11px] font-semibold text-gray-600 hover:border-indigo-400 hover:text-indigo-600 dark:border-gray-700 dark:text-gray-300"
            >
                + Add {{ field.label }} Item
            </button>
        </div>

        <input
            v-else
            :type="field.type === 'number' ? 'number' : 'text'"
            :aria-label="field.label"
            :value="String(modelValue ?? '')"
            :placeholder="field.placeholder ?? ''"
            @input="emitDebounced(field.type === 'number' ? Number(($event.target as HTMLInputElement).value) : ($event.target as HTMLInputElement).value)"
            @change="emitImmediate(field.type === 'number' ? Number(($event.target as HTMLInputElement).value) : ($event.target as HTMLInputElement).value)"
            style="padding: 0.5rem 0.75rem;"
            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
        />

        <div v-if="field.dynamic_tags" class="space-y-1.5 pt-1" data-dynamic-tags-bar="true">
            <div v-if="detectedDynamicTags(modelValue).length > 0" class="flex flex-wrap items-center gap-1">
                <span class="text-[9px] font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Active variables:</span>
                <span
                    v-for="active in detectedDynamicTags(modelValue)"
                    :key="active.expr"
                    :title="active.expr"
                    class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300"
                >
                    {{ active.label }}
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-1">
                <span class="text-[9px] font-medium text-gray-500">Insert variable:</span>
                <button
                    v-for="tag in dynamicTags"
                    :key="tag.expr"
                    type="button"
                    :title="`${tag.description} (${tag.expr})`"
                    @click="appendDynamicTag(tag.expr)"
                    class="min-h-[22px] rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] font-medium text-gray-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-indigo-950"
                >
                    + {{ tag.label }}
                </button>
            </div>
        </div>
    </div>
</template>
