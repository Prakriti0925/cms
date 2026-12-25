<script setup lang="ts">
import { ref } from 'vue';
import type { InspectorField } from './types';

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
        emit('update:modelValue', data.url);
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
        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ field.label }}</label>

        <textarea
            v-if="field.type === 'textarea' || field.type === 'richtext'"
            rows="3"
            :value="String(modelValue ?? '')"
            :placeholder="field.placeholder ?? ''"
            @change="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
            style="padding: 0.5rem 0.75rem;"
            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
        ></textarea>

        <select
            v-else-if="field.type === 'select'"
            :value="String(modelValue ?? '')"
            @change="emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
            style="padding: 0.5rem 0.75rem;"
            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
        >
            <option v-for="(lbl, val) in field.options ?? {}" :key="val" :value="val">{{ lbl }}</option>
        </select>

        <label v-else-if="field.type === 'toggle'" class="inline-flex items-center gap-2 text-xs">
            <input
                type="checkbox"
                :checked="Boolean(modelValue)"
                @change="emit('update:modelValue', ($event.target as HTMLInputElement).checked)"
                class="rounded border-gray-300"
            />
            <span>Enabled</span>
        </label>

        <div v-else-if="field.type === 'media'" class="space-y-1.5">
            <input
                type="text"
                :value="String(modelValue ?? '')"
                :placeholder="field.placeholder ?? 'https://... or /storage/...'"
                @change="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
                style="padding: 0.5rem 0.75rem;"
                class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
            />
            <div class="flex items-center gap-2">
                <label class="cursor-pointer rounded-lg bg-primary-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-primary-500">
                    {{ uploading ? 'Uploading...' : 'Upload Image' }}
                    <input type="file" accept="image/*" class="hidden" :disabled="uploading" @change="onFileChange" />
                </label>
                <span v-if="uploadError" class="text-[10px] text-red-500">{{ uploadError }}</span>
            </div>
            <img
                v-if="typeof modelValue === 'string' && modelValue !== ''"
                :src="modelValue"
                alt="Preview"
                class="h-20 w-full rounded-lg border border-gray-200 object-cover dark:border-gray-700"
            />
        </div>

        <input
            v-else
            :type="field.type === 'number' ? 'number' : 'text'"
            :value="String(modelValue ?? '')"
            :placeholder="field.placeholder ?? ''"
            @change="emit('update:modelValue', field.type === 'number' ? Number(($event.target as HTMLInputElement).value) : ($event.target as HTMLInputElement).value)"
            style="padding: 0.5rem 0.75rem;"
            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
        />
    </div>
</template>
