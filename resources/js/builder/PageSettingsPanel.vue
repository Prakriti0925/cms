<script setup lang="ts">
import type { BuilderBootstrap } from './types';

defineProps<{
    page: BuilderBootstrap['page'];
    revisions: BuilderBootstrap['revisions'];
}>();

const emit = defineEmits<{
    (e: 'dirty'): void;
    (e: 'restore', revisionId: number): void;
}>();
</script>

<template>
    <div class="space-y-3 text-xs">
        <div>
            <label class="font-medium">Page Title</label>
            <input
                v-model="page.title"
                @change="emit('dirty')"
                type="text"
                class="mt-1 w-full rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
            />
        </div>
        <div>
            <label class="font-medium">Slug</label>
            <input
                v-model="page.slug"
                @change="emit('dirty')"
                type="text"
                class="mt-1 w-full rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
            />
        </div>
        <div>
            <label class="font-medium">SEO Meta Title</label>
            <input
                v-model="page.meta_title"
                @change="emit('dirty')"
                type="text"
                class="mt-1 w-full rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
            />
        </div>
        <div>
            <label class="font-medium">SEO Meta Description</label>
            <textarea
                v-model="page.meta_description"
                @change="emit('dirty')"
                rows="3"
                class="mt-1 w-full rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
            ></textarea>
        </div>

        <div class="space-y-1.5 border-t border-gray-200 pt-2 dark:border-gray-700">
            <h4 class="font-semibold">Page Chrome Toggles</h4>
            <label class="flex items-center gap-2">
                <input v-model="page.hide_header" @change="emit('dirty')" type="checkbox" class="rounded border-gray-300" />
                <span>Hide Global Header</span>
            </label>
            <label class="flex items-center gap-2">
                <input v-model="page.hide_footer" @change="emit('dirty')" type="checkbox" class="rounded border-gray-300" />
                <span>Hide Global Footer</span>
            </label>
            <label class="flex items-center gap-2">
                <input v-model="page.hide_announcement_bar" @change="emit('dirty')" type="checkbox" class="rounded border-gray-300" />
                <span>Hide Announcement Bar</span>
            </label>
        </div>

        <div v-if="revisions.length > 0" class="border-t border-gray-200 pt-2 dark:border-gray-700">
            <h4 class="mb-1.5 font-semibold">Recent Revisions</h4>
            <div class="space-y-1">
                <div
                    v-for="rev in revisions"
                    :key="rev.id"
                    class="flex items-center justify-between rounded border border-gray-200 px-2 py-1 dark:border-gray-700"
                >
                    <span>v{{ rev.version }} &middot; {{ rev.created_at }}</span>
                    <button type="button" @click="emit('restore', rev.id)" class="font-semibold text-primary-600 hover:underline">Restore</button>
                </div>
            </div>
        </div>
    </div>
</template>
