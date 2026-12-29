<script setup lang="ts">
import { computed, ref } from 'vue';
import ImageFocalPointEditor from './ImageFocalPointEditor.vue';
import InspectorFieldRenderer from './InspectorFieldRenderer.vue';
import InspectorStylePanel from './InspectorStylePanel.vue';
import ComputedStylesPanel from './ComputedStylesPanel.vue';
import { CLIENT_FIRST_SUGGESTIONS } from './stylePresets';
import LayoutInspector from './LayoutInspector.vue';
import AnimationPanel from './AnimationPanel.vue';
import type { BlockNode, Breakpoint, StyleState, WidgetDefinition } from './types';

const props = defineProps<{
    block: BlockNode;
    widget: WidgetDefinition;
    activeTab: 'general' | 'layout' | 'style' | 'interactions' | 'advanced';
    breakpoint: Breakpoint;
    styleState: StyleState;
    brandSwatches: Record<string, string>;
    canManageCustomCode: boolean;
    canLock: boolean;
    mediaUploadUrl: string;
    csrfToken: string;
    allBlocks?: BlockNode[];
    canvasFrame?: HTMLIFrameElement | null;
}>();

const emit = defineEmits<{
    (e: 'update:activeTab', tab: 'general' | 'layout' | 'style' | 'interactions' | 'advanced'): void;
    (e: 'update:styleState', state: StyleState): void;
    (e: 'updateField', field: string, value: unknown): void;
    (e: 'updateStyle', prop: string, value: string): void;
    (e: 'updateStylesBatch', entries: Record<string, string>): void;
    (e: 'applyColumnProportions', ratios: number[]): void;
    (e: 'resetBreakpoint'): void;
    (e: 'copyBreakpoint', fromBp: Breakpoint): void;
    (e: 'selectBlock', blockId: string): void;
    (e: 'updateAnchor', value: string): void;
    (e: 'updateInteraction', key: string, value: unknown): void;
    (e: 'toggleLock', key: 'move' | 'delete' | 'content_only'): void;
    (e: 'attachClass', slug: string): void;
    (e: 'detachClass', slug: string): void;
    (e: 'detachInstance'): void;
    (e: 'replace'): void;
    (e: 'saveAsComponent'): void;
    (e: 'openDesignSystem'): void;
    (e: 'openDiagnostics'): void;
    (e: 'openStyleLibrary'): void;
    (e: 'applyRawJson', data: Record<string, unknown>): void;
    (e: 'copyBlock'): void;
    (e: 'pasteBlock'): void;
    (e: 'copyStyle'): void;
    (e: 'pasteStyle'): void;
    (e: 'duplicate'): void;
    (e: 'delete'): void;
}>();

const isLinkedPreset = computed(() => Boolean(props.block.preset_id && props.block.sync_mode === 'linked'));
const interactions = computed<Record<string, any>>(() => (props.block.data?.interactions as Record<string, any>) ?? {});

const jsonError = ref('');
const newGlobalClass = ref('');
const attachedClasses = computed<string[]>(() =>
    Array.isArray(props.block.data?.style_classes) ? (props.block.data.style_classes as string[]) : [],
);

function addGlobalClass(): void {
    const slug = newGlobalClass.value.trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-|-$/g, '');
    if (!slug) return;
    emit('attachClass', slug);
    newGlobalClass.value = '';
}

function onRawJsonChange(event: Event): void {
    try {
        const parsed = JSON.parse((event.target as HTMLTextAreaElement).value);
        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
            jsonError.value = '';
            emit('applyRawJson', parsed);
        } else {
            jsonError.value = 'Block data must be a JSON object.';
        }
    } catch {
        jsonError.value = 'Block data must be valid JSON.';
    }
}
</script>

<template>
    <div style="display: flex; flex-direction: column; height: 100%; gap: 0.75rem;">
        <!-- Block Identity Strip -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 dark:bg-gray-800" style="padding: 0.5rem 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 0;">
                <span class="truncate text-xs font-bold">{{ widget.label }}</span>
                <span class="rounded bg-gray-200 text-[10px] font-semibold uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300" style="padding: 0.1rem 0.4rem;">{{ widget.category }}</span>
            </div>
            <div class="flex items-center gap-1">
                <button
                    v-if="!readOnly"
                    type="button"
                    @click="emit('replace')"
                    class="rounded border border-gray-300 px-1.5 py-0.5 text-[9px] font-semibold text-gray-600 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                    title="Replace this widget"
                >
                    Replace
                </button>
                <button
                    v-if="!readOnly && !isLinkedPreset"
                    type="button"
                    @click="emit('saveAsComponent')"
                    class="rounded border border-indigo-300 px-1.5 py-0.5 text-[9px] font-semibold text-indigo-600 hover:bg-indigo-50 dark:border-indigo-700 dark:text-indigo-300"
                    title="Save as reusable component"
                >
                    + Comp
                </button>
                <template v-if="isLinkedPreset">
                    <span class="rounded bg-purple-600 text-[10px] font-semibold text-white" style="padding: 0.1rem 0.45rem;">Linked</span>
                    <button
                        type="button"
                        @click="emit('detachInstance')"
                        class="rounded border border-purple-300 px-1.5 py-0.5 text-[9px] font-semibold text-purple-700 hover:bg-purple-50 dark:border-purple-700 dark:text-purple-300"
                        title="Detach from master component"
                    >
                        Detach
                    </button>
                </template>
            </div>
        </div>

        <!-- Segmented Tab Bar: Content | Layout | Style | Motion | Adv -->
        <div
            data-inspector-tabs="true"
            class="rounded-lg bg-gray-100 p-0.5 dark:bg-gray-800"
            style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 2px;"
        >
            <button
                v-for="tab in ([
                    { id: 'general', label: 'Content' },
                    { id: 'layout', label: 'Layout' },
                    { id: 'style', label: 'Style' },
                    { id: 'interactions', label: 'Motion' },
                    { id: 'advanced', label: 'Adv' },
                ] as const)"
                :key="tab.id"
                type="button"
                :data-inspector-tab="tab.id"
                @click="emit('update:activeTab', tab.id)"
                :class="activeTab === tab.id ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white'"
                class="rounded-md px-1 py-1.5 text-[10px] font-semibold transition"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Scrollable Tab Body -->
        <div style="flex: 1; max-height: calc(100vh - 230px); overflow-y: auto; display: flex; flex-direction: column; gap: 0.75rem; padding-right: 0.25rem;">
            <!-- General Tab -->
            <template v-if="activeTab === 'general'">
                <InspectorFieldRenderer
                    v-for="field in widget.inspector_fields"
                    :key="field.name"
                    :field="field"
                    :model-value="block.data[field.name]"
                    :media-upload-url="mediaUploadUrl"
                    :csrf-token="csrfToken"
                    @update:model-value="emit('updateField', field.name, $event)"
                />

                <ImageFocalPointEditor
                    v-if="block.type === 'image'"
                    :image-url="typeof block.data?.media_url === 'string' ? block.data.media_url : (typeof block.data?.url === 'string' ? block.data.url : '')"
                    :style-obj="((block.data?.style ?? {}) as Record<string, any>)"
                    :breakpoint="breakpoint"
                    :style-state="styleState"
                    :read-only="false"
                    @update="emit('updateStyle', 'object_position', $event)"
                />

                <p v-if="widget.inspector_fields.length === 0" class="text-xs text-gray-500">
                    This block has no content fields — use the <strong>Layout</strong>, <strong>Style</strong>, or <strong>Motion</strong> tabs.
                </p>
            </template>

            <!-- Unified Layout Tab -->
            <LayoutInspector
                v-else-if="activeTab === 'layout'"
                :style-obj="((block.data?.style ?? {}) as Record<string, any>)"
                :breakpoint="breakpoint"
                :style-state="styleState"
                :read-only="false"
                :all-blocks="allBlocks"
                :child-count="Array.isArray(block.data?.blocks) ? block.data.blocks.length : 0"
                @update-style="(prop, val) => emit('updateStyle', prop, val)"
                @update-styles-batch="(entries) => emit('updateStylesBatch', entries)"
                @apply-column-proportions="(ratios) => emit('applyColumnProportions', ratios)"
                @reset-breakpoint="emit('resetBreakpoint')"
                @select-block="(id) => emit('selectBlock', id)"
            />

            <!-- Style Tab (Classes + States + 9 CSS Accordions) -->
            <InspectorStylePanel
                v-else-if="activeTab === 'style'"
                :block="block"
                :breakpoint="breakpoint"
                :style-state="styleState"
                :brand-swatches="brandSwatches"
                :can-manage-custom-code="canManageCustomCode"
                @update:style-state="emit('update:styleState', $event)"
                @update-style="(prop, val) => emit('updateStyle', prop, val)"
                @update-custom-css="(css) => emit('updateField', 'custom_css', css)"
                @attach-class="emit('attachClass', $event)"
                @detach-class="emit('detachClass', $event)"
                @open-design-system="emit('openDesignSystem')"
                @open-diagnostics="emit('openDiagnostics')"
                @open-style-library="emit('openStyleLibrary')"
                @copy-breakpoint="emit('copyBreakpoint', $event)"
            />

            <!-- Advanced Tab (Global Classes, Custom CSS, Cascade/Computed Inspector, Raw JSON) -->
            <div v-else-if="activeTab === 'advanced'" data-advanced-tab-panel="true" class="space-y-3 text-xs">
                <div class="rounded-lg border border-gray-200 p-2.5 dark:border-gray-700">
                    <div class="mb-1.5 text-[11px] font-semibold text-gray-800 dark:text-gray-100">Global CSS Classes</div>
                    <div v-if="attachedClasses.length > 0" class="mb-2 flex flex-wrap gap-1">
                        <span
                            v-for="slug in attachedClasses"
                            :key="slug"
                            class="inline-flex items-center gap-1 rounded-full bg-primary-600/10 px-2 py-0.5 text-[10px] font-semibold text-primary-700 dark:text-primary-300"
                        >
                            .{{ slug }}
                            <button type="button" @click="emit('detachClass', slug)" class="hover:text-red-500">&times;</button>
                        </span>
                    </div>
                    <div class="flex gap-1">
                        <input
                            v-model="newGlobalClass"
                            list="cms-adv-client-first-classes"
                            type="text"
                            placeholder="Attach class (e.g. button-primary)…"
                            @keyup.enter="addGlobalClass"
                            class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800"
                        />
                        <datalist id="cms-adv-client-first-classes">
                            <option v-for="cls in CLIENT_FIRST_SUGGESTIONS" :key="cls" :value="cls" />
                        </datalist>
                        <button type="button" @click="addGlobalClass" class="shrink-0 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">+</button>
                    </div>
                </div>

                <div v-if="canManageCustomCode" class="rounded-lg border border-gray-200 p-2.5 dark:border-gray-700">
                    <div class="mb-1.5 text-[11px] font-semibold text-gray-800 dark:text-gray-100">Custom CSS (Scoped)</div>
                    <textarea
                        rows="3"
                        data-advanced-custom-css="true"
                        :value="String(block.data?.custom_css ?? '')"
                        @change="emit('updateField', 'custom_css', ($event.target as HTMLTextAreaElement).value)"
                        placeholder="border: 1px solid #e2e8f0;"
                        class="w-full rounded border border-gray-300 px-2 py-1 font-mono text-[11px] dark:border-gray-700 dark:bg-gray-800"
                    ></textarea>
                </div>

                <details
                    class="rounded-lg border border-gray-200 bg-gray-50/70 p-2.5 dark:border-gray-700 dark:bg-gray-900/40"
                    data-css-inspector-section="true"
                >
                    <summary class="cursor-pointer select-none text-[11px] font-semibold text-gray-800 dark:text-gray-100">
                        CSS Cascade &amp; Computed Inspector
                    </summary>
                    <div class="mt-2.5">
                        <ComputedStylesPanel
                            :block="block"
                            :breakpoint="breakpoint"
                            :style-state="styleState"
                            :canvas-frame="canvasFrame ?? null"
                        />
                    </div>
                </details>

                <details class="rounded-lg border border-gray-200 p-2.5 dark:border-gray-700">
                    <summary class="cursor-pointer text-[11px] font-semibold text-gray-600 dark:text-gray-300">Raw Block JSON</summary>
                    <textarea
                        rows="6"
                        :value="JSON.stringify(block.data, null, 2)"
                        @change="onRawJsonChange"
                        class="mt-2 w-full rounded-lg border border-gray-300 p-2 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    ></textarea>
                    <p v-if="jsonError" role="alert" class="mt-1 text-[11px] font-medium text-red-600 dark:text-red-400">{{ jsonError }}</p>
                </details>
            </div>

            <!-- Motion & Interactions Tab -->
            <template v-else>
                <AnimationPanel
                    :style-obj="(block.data?.style as Record<string, any>) ?? {}"
                    :breakpoint="breakpoint"
                    :style-state="styleState"
                    :read-only="readOnly"
                    @update-style="(p, v) => emit('updateStyle', p, v)"
                    @update-styles-batch="(entries) => emit('updateStylesBatch', entries)"
                />
                <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                    <label class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">HTML Anchor (id)</label>
                    <input
                        type="text"
                        :value="block.anchor ?? ''"
                        @change="emit('updateAnchor', ($event.target as HTMLInputElement).value)"
                        placeholder="e.g. pricing-section"
                        style="padding: 0.5rem 0.75rem;"
                        class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
                    />
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                    <label class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Entrance Animation</label>
                    <select
                        :value="interactions.entrance ?? 'none'"
                        @change="emit('updateInteraction', 'entrance', ($event.target as HTMLSelectElement).value)"
                        style="padding: 0.5rem 0.75rem;"
                        class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
                    >
                        <option value="none">None</option>
                        <option value="fade_in">Fade In</option>
                        <option value="fade_up">Fade Up</option>
                        <option value="fade_down">Fade Down</option>
                        <option value="slide_left">Slide Left</option>
                        <option value="slide_right">Slide Right</option>
                        <option value="scale_in">Scale In</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem;">
                    <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                        <label class="text-[10px] font-semibold uppercase text-gray-500">Duration (ms)</label>
                        <input
                            type="number"
                            min="100"
                            max="2000"
                            step="50"
                            :value="interactions.duration ?? 500"
                            @change="emit('updateInteraction', 'duration', Number(($event.target as HTMLInputElement).value))"
                            style="padding: 0.45rem 0.6rem;"
                            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
                        />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                        <label class="text-[10px] font-semibold uppercase text-gray-500">Delay (ms)</label>
                        <input
                            type="number"
                            min="0"
                            max="2000"
                            step="50"
                            :value="interactions.delay ?? 0"
                            @change="emit('updateInteraction', 'delay', Number(($event.target as HTMLInputElement).value))"
                            style="padding: 0.45rem 0.6rem;"
                            class="w-full rounded-lg border border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"
                        />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs">
                    <input
                        type="checkbox"
                        :checked="Boolean(interactions.disable_mobile)"
                        @change="emit('updateInteraction', 'disable_mobile', ($event.target as HTMLInputElement).checked)"
                        class="rounded border-gray-300"
                    />
                    <span>Disable motion on mobile</span>
                </label>

                <div v-if="canLock" class="space-y-1.5 border-t border-gray-200 pt-3 dark:border-gray-700">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Client Guardrails (Admin)</div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" :checked="Boolean(block.locks?.move)" @change="emit('toggleLock', 'move')" class="rounded border-gray-300" />
                        <span>Prevent Moving</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" :checked="Boolean(block.locks?.delete)" @change="emit('toggleLock', 'delete')" class="rounded border-gray-300" />
                        <span>Prevent Deletion</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" :checked="Boolean(block.locks?.content_only)" @change="emit('toggleLock', 'content_only')" class="rounded border-gray-300" />
                        <span>Lock Styles (Content Only)</span>
                    </label>
                </div>
            </template>
        </div>

        <!-- Sticky Bottom Copy/Paste & Duplicate | Delete Bar -->
        <div class="space-y-2 border-t border-gray-200 pt-3 dark:border-gray-700">
            <div class="grid grid-cols-2 gap-1.5">
                <button type="button" @click="emit('copyBlock')" class="rounded-lg border border-gray-200 py-1 text-[11px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">Copy Block</button>
                <button type="button" @click="emit('pasteBlock')" class="rounded-lg border border-gray-200 py-1 text-[11px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">Paste Block</button>
                <button type="button" @click="emit('copyStyle')" class="rounded-lg border border-gray-200 py-1 text-[11px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">Copy Style</button>
                <button type="button" @click="emit('pasteStyle')" class="rounded-lg border border-gray-200 py-1 text-[11px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">Paste Style</button>
            </div>
            <div class="flex items-center" style="gap: 0.5rem;">
                <button
                    type="button"
                    @click="emit('duplicate')"
                    style="flex: 1; padding: 0.55rem 0.75rem;"
                    class="rounded-lg border border-gray-300 text-xs font-semibold hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-800"
                >
                    Duplicate
                </button>
                <button
                    type="button"
                    @click="emit('delete')"
                    style="padding: 0.55rem 0.9rem; border: 1px solid #fca5a5;"
                    class="rounded-lg text-xs font-semibold text-red-700 hover:bg-red-500/10 dark:text-red-400"
                >
                    Delete
                </button>
            </div>
        </div>
    </div>
</template>
