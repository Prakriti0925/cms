export type { CanvasBridgeError, CanvasBridgeMessage } from './protocol';

export type Breakpoint = 'base' | 'tablet' | 'mobile';
export type Viewport = 'desktop' | 'tablet' | 'mobile';
export type StyleState = 'normal' | 'hover' | 'focus' | 'focus-visible' | 'active';
export type BuilderMode = 'edit' | 'preview';

export interface BlockLocks {
    move?: boolean;
    delete?: boolean;
    content_only?: boolean;
}

export type StyleProperties = Record<string, string | number | boolean | undefined>;

export interface ResponsiveStyleMap {
    base?: Record<StyleState, StyleProperties>;
    tablet?: Record<StyleState, StyleProperties>;
    mobile?: Record<StyleState, StyleProperties>;
    [key: string]: unknown;
}

export interface BlockNode {
    id: string;
    type: string;
    schema_version: number;
    anchor?: string;
    preset_id?: number;
    sync_mode?: 'linked' | 'detached';
    locks?: BlockLocks;
    global_classes?: string[];
    data: Record<string, unknown>;
}

export interface BlockDocument {
    schema_version: number;
    blocks: BlockNode[];
}

export interface InspectorField {
    name: string;
    label: string;
    type: 'text' | 'textarea' | 'richtext' | 'select' | 'url' | 'media' | 'toggle' | 'number' | 'repeater';
    options?: Record<string, string>;
    placeholder?: string;
    dynamic_tags?: boolean;
    schema?: InspectorField[];
}

export interface WidgetDefinition {
    type: string;
    label: string;
    category: string;
    icon: string;
    keywords: string[];
    schema_version: number;
    default_data: Record<string, unknown>;
    inspector_fields: InspectorField[];
    requires_product: string | null;
}

export interface PatternDefinition {
    key: string;
    label: string;
    description?: string;
    category?: string;
    blocks: BlockNode[];
}

export interface GlobalClassItem {
    id: number;
    name: string;
    slug: string;
    styles: ResponsiveStyleMap;
}

export interface HealthIssue {
    level: 'warning' | 'error';
    code: string;
    message: string;
    block_index: number | null;
}

export interface ProTemplateDefinition {
    slug: string;
    name: string;
    kind: 'blocks' | 'pages' | 'templates';
    category?: string;
    description: string;
    requires_product: string;
    product_slug: string;
    licensed: boolean;
    blocks: Array<{ type: string; schema_version?: number; data: Record<string, unknown> }>;
}

export interface BuilderBootstrap {
    page: {
        id: number;
        title: string;
        slug: string;
        status: string;
        meta_title: string;
        meta_description: string;
        hide_header: boolean;
        hide_footer: boolean;
        hide_announcement_bar: boolean;
    };
    document: BlockDocument;
    document_revision: number;
    protocol_version: number;
    lock: {
        acquired: boolean;
        token: string | null;
        owner_name: string | null;
        expires_at: string | null;
        ttl_seconds: number;
    };
    widgets: WidgetDefinition[];
    entitlements: string[];
    patterns: PatternDefinition[];
    templates: ProTemplateDefinition[];
    presets: Array<{ id: number; name: string; block_type: string; sync_mode: string; data: Record<string, unknown>; schema_version: number }>;
    global_classes: GlobalClassItem[];
    brand_swatches: Record<string, string>;
    revisions: Array<{ id: number; version: number; title: string; created_at: string | null }>;
    permissions: {
        canLock: boolean;
        canManageCustomCode: boolean;
        canPublish: boolean;
    };
    urls: {
        canvas: string;
        draft_preview: string;
        render: string;
        render_fragment?: string;
        draft: string;
        publish: string;
        lock_heartbeat: string;
        lock_release: string;
        presets: string;
        restore_base: string;
        media: string;
        pages_index: string;
        licenses: string;
        marketplace: string;
        marketplace_browser: string;
    };
}

export interface BuilderRenderResponse {
    channel: 'cms-builder';
    protocolVersion: number;
    type: 'render' | 'fragment';
    requestId: string;
    documentRevision: number;
    payload: {
        html: string;
        css: string;
        assets: { css: string[]; js: string[] };
        schemaVersion: number;
        fragments?: Record<string, string>;
        blockId?: string;
    };
    error: { code: string; message: string } | null;
    html: string;
    css: string;
    assets: { css: string[]; js: string[] };
}

export interface BuilderErrorEnvelope {
    channel: 'cms-builder';
    protocolVersion: number;
    type: 'error';
    requestId: string;
    documentRevision: number;
    payload: Record<string, unknown>;
    error: { code: string; message: string };
}
