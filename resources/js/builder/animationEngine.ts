/**
 * Phase 6 — Professional Animation & Keyframe Engine.
 * Pure, strictly validated animation presets and custom keyframe serialization.
 */

export interface AnimationPreset {
    id: string;
    label: string;
    animation_name: string;
    animation_duration: string;
    animation_timing_function: string;
    animation_fill_mode: string;
    animation_iteration_count: string;
}

export interface KeyframeStop {
    percent: number;
    opacity?: number;
    transform?: string;
    filter?: string;
    backgroundColor?: string;
}

export const ANIMATION_PRESETS: readonly AnimationPreset[] = [
    { id: 'none', label: 'None', animation_name: 'none', animation_duration: '600ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'fade-in', label: 'Fade In', animation_name: 'cms-fade-in', animation_duration: '600ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'fade-out', label: 'Fade Out', animation_name: 'cms-fade-out', animation_duration: '600ms', animation_timing_function: 'ease-in', animation_fill_mode: 'forwards', animation_iteration_count: '1' },
    { id: 'slide-up', label: 'Slide Up', animation_name: 'cms-slide-up', animation_duration: '650ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'slide-down', label: 'Slide Down', animation_name: 'cms-slide-down', animation_duration: '650ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'slide-left', label: 'Slide Left', animation_name: 'cms-slide-left', animation_duration: '650ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'slide-right', label: 'Slide Right', animation_name: 'cms-slide-right', animation_duration: '650ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'zoom-in', label: 'Zoom In', animation_name: 'cms-zoom-in', animation_duration: '550ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'zoom-out', label: 'Zoom Out', animation_name: 'cms-zoom-out', animation_duration: '550ms', animation_timing_function: 'ease-out', animation_fill_mode: 'both', animation_iteration_count: '1' },
    { id: 'rotate', label: 'Rotate', animation_name: 'cms-rotate', animation_duration: '2000ms', animation_timing_function: 'linear', animation_fill_mode: 'none', animation_iteration_count: 'infinite' },
    { id: 'bounce', label: 'Bounce', animation_name: 'cms-bounce', animation_duration: '900ms', animation_timing_function: 'ease-in-out', animation_fill_mode: 'both', animation_iteration_count: 'infinite' },
    { id: 'pulse', label: 'Pulse', animation_name: 'cms-pulse', animation_duration: '1400ms', animation_timing_function: 'ease-in-out', animation_fill_mode: 'both', animation_iteration_count: 'infinite' },
] as const;

export function isValidKeyframeName(name: string): boolean {
    return /^[a-z][a-z0-9-]{1,31}$/i.test(name.trim());
}

export function validateKeyframeStop(stop: KeyframeStop): boolean {
    if (!Number.isFinite(stop.percent) || stop.percent < 0 || stop.percent > 100) return false;
    if (stop.opacity !== undefined && (!Number.isFinite(stop.opacity) || stop.opacity < 0 || stop.opacity > 1)) return false;
    if (stop.transform && /[;{}<>`]|url\s*\(|expression\s*\(/i.test(stop.transform)) return false;
    if (stop.filter && /[;{}<>`]|url\s*\(|expression\s*\(/i.test(stop.filter)) return false;
    if (stop.backgroundColor && !/^(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\)|transparent)$/i.test(stop.backgroundColor.trim())) return false;
    return true;
}

export function serializeKeyframes(name: string, stops: readonly KeyframeStop[]): string {
    if (!isValidKeyframeName(name) || stops.length < 2) return '';
    const sorted = [...stops].sort((a, b) => a.percent - b.percent);
    const rules: string[] = [];
    for (const s of sorted) {
        if (!validateKeyframeStop(s)) return '';
        const decls: string[] = [];
        if (s.opacity !== undefined) decls.push(`opacity: ${s.opacity}`);
        if (s.transform) decls.push(`transform: ${s.transform.trim()}`);
        if (s.filter) decls.push(`filter: ${s.filter.trim()}`);
        if (s.backgroundColor) decls.push(`background-color: ${s.backgroundColor.trim()}`);
        if (decls.length > 0) rules.push(`${Math.round(s.percent)}% { ${decls.join('; ')}; }`);
    }
    return rules.length >= 2 ? `@keyframes ${name.trim()} { ${rules.join(' ')} }` : '';
}
