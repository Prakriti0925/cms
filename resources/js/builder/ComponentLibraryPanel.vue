<script setup lang="ts">
import { computed, ref } from 'vue';

export interface ReusableComponentItem {
    id: number;
    name: string;
    slug: string;
    block_type: string;
    schema_version: number;
    sync_mode: string;
    data: Record<string, unknown>;
}

const props = defineProps<{
    components: ReusableComponentItem[];
    loading: boolean;
    readOnly: boolean;
}>();

const emit = defineEmits<{
    (e: 'insert', item: ReusableComponentItem): void;
    (e: 'delete', item: ReusableComponentItem): void;
    (e: 'refresh'): void;
}>();

const search = ref('');
const selectedType = ref('all');
const favorites = ref<Record<number, boolean>>({});

const types = computed(() => {
    const set = new Set(props.components.map((c) => c.block_type));
    return ['all', ...Array.from(set)];
});

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.components.filter((c) => {
        if (selectedType.value !== 'all' && c.block_type !== selectedType.value) return false;
        if (!q) return true;
        return c.name.toLowerCase().includes(q) || c.block_type.toLowerCase().includes(q);
    });
});

function toggleFav(id: number): void {
    favorites.value[id] = !favorites.value[id];
}
</script>

<template>
    <div class="space-y-2.5 text-xs">
        <div class="flex items-center gap-1">
            <input
                v-model="search"
                type="search"
                placeholder="Search components…"
                aria-label="Search reusable components"
                class="min-w-0 flex-1 rounded-lg border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800"
            />
            <button
                type="button"
                @click="emit('refresh')"
                class="shrink-0 rounded-lg border border-gray-300 px-2 py-1 text-[10px] font-semibold text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                title="Refresh components"
            >
                ↻
            </button>
        </div>

        <div v-if="types.length > 2" class="flex flex-wrap gap-1">
            <button
                v-for="t in types"
                :key="t"
                type="button"
                @click="selectedType = t"
                :class="selectedType === t ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                class="rounded px-2 py-0.5 text-[10px] font-medium capitalize"
            >
                {{ t.replace(/_/g, ' ') }}
            </button>
        </div>

        <div v-if="loading" class="py-6 text-center text-[11px] text-gray-400">
            Loading components…
        </div>

        <div v-else-if="filtered.length === 0" class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-[11px] text-gray-500 dark:border-gray-700">
            No reusable components yet. Use <strong>Save template</strong> or save a block preset to build your library.
        </div>

        <div v-else class="space-y-1.5" style="max-height: 58vh; overflow-y: auto;">
            <div
                v-for="item in filtered"
                :key="item.id"
                class="rounded-lg border border-gray-200 p-2 transition hover:border-primary-500 dark:border-gray-700 dark:bg-gray-800/40"
            >
                <div class="flex items-start justify-between gap-1.5">
                    <div class="min-w-0">
                        <div class="truncate text-[11px] font-semibold text-gray-900 dark:text-white">{{ item.name }}</div>
                        <div class="mt-0.5 flex items-center gap-1.5 text-[9px] text-gray-500">
                            <span class="capitalize">{{ item.block_type.replace(/_/g, ' ') }}</span>
                            <span>·</span>
                            <span class="font-semibold text-purple-600 dark:text-purple-400">{{ item.sync_mode }}</span>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="toggleFav(item.id)"
                        class="text-xs leading-none"
                        :class="favorites[item.id] ? 'text-amber-500' : 'text-gray-300 hover:text-amber-400'"
                        title="Favorite"
                    >
                        ★
                    </button>
                </div>
                <div class="mt-2 flex items-center justify-between gap-1.5">
                    <button
                        type="button"
                        :disabled="readOnly"
                        @click="emit('insert', item)"
                        class="flex-1 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-primary-500 disabled:opacity-40"
                    >
                        + Insert
                    </button>
                    <button
                        type="button"
                        :disabled="readOnly"
                        @click="emit('delete', item)"
                        class="rounded border border-gray-200 px-1.5 py-1 text-[10px] text-gray-500 hover:border-red-300 hover:text-red-600 dark:border-gray-700"
                        title="Delete component"
                    >
                        &times;
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
