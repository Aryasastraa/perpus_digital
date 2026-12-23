/**
 * One panel on the dashboard, as sent by `WidgetRegistry::payloadFor()`.
 *
 * A widget the user may not see is **absent** from this array, never present
 * with a zero. A forbidden 0 and a real 0 look identical on screen, so the
 * backend never sends the first — see `WidgetRegistry::payloadFor()`.
 */
export type Widget = {
    key: string;
    title: string;
    /** Which component draws it; unknown names fall back to a neutral panel. */
    component: string;
    group: string;
    size: 'sm' | 'md' | 'lg' | 'full';
    icon: string;
    data: Record<string, unknown>;
};

/** Which filter controls to draw, decided by the visible widgets. */
export type FilterControl = 'period';

export type FilterState = {
    /** `Y-m-d`, or null when that end is open — the default is all time. */
    from: string | null;
    to: string | null;
};

/** Payload of a `stat` widget: one number, optionally with context. */
export type StatData = {
    value: number | string;
    caption?: string;
    /** Null when the previous period held nothing to compare against. */
    delta_percent?: number | null;
    href?: string;
};

export type Tone = 'neutral' | 'positive' | 'warning' | 'negative';

/** Payload of a `kpi-grid` widget: a row of headline figures. */
export type KpiData = {
    tiles: {
        label: string;
        value: number | string;
        caption: string;
        /** Lucide icon name, resolved through `ICONS` in use-navigation. */
        icon: string;
        tone: Tone;
        /** When present the caption is replaced by a period-over-period delta. */
        delta_percent?: number | null;
    }[];
};

/** Payload of a `bar-chart` widget: buckets, optionally stacked by segment. */
export type BarChartData = {
    series: {
        label: string;
        sublabel: string;
        total: number;
        /** Omit for a single-colour bar (drawn in the first legend colour). */
        segments?: { key: string; value: number }[];
    }[];
    legend: { key: string; label: string; color: string }[];
};

/** Payload of a `stacked-bar` widget: one bar split into labelled segments. */
export type StackedBarData = {
    total: number;
    segments: {
        label: string;
        value: number;
        percent: number;
        color: string;
    }[];
};

/** Payload of a `funnel` widget: stages, each a share of the top. */
export type FunnelData = {
    stages: { label: string; value: number; percent: number }[];
};

/** Payload of a `donut` widget. */
export type DonutData = {
    total: number;
    slices: {
        label: string;
        value: number;
        percent: number;
        color: string;
    }[];
};

/** Payload of a `table` widget. */
export type TableData = {
    columns: {
        key: string;
        label: string;
        align?: 'left' | 'right';
        suffix?: string;
    }[];
    rows: Record<string, string | number | boolean>[];
    note?: string;
    empty?: string;
};

/** Payload of a `list` widget: a few rows, each optionally a link. */
export type ListData = {
    items: {
        id: string | number;
        label: string;
        meta?: string;
        href?: string;
    }[];
    empty?: string;
};

/** Payload of a `ranked-bars` widget: a short ranked list with bars. */
export type RankedBarsData = {
    caption?: string;
    items: {
        label: string;
        value: number;
        /** 0–100, scaled by the widget — share of the total or of the top row. */
        percent: number;
        /** Optional trailing note, e.g. "32%". */
        suffix?: string;
    }[];
    empty?: string;
};

/** Payload of a `breakdown` widget: one number split into toned rows. */
export type BreakdownData = {
    total: number;
    caption?: string;
    rows: {
        label: string;
        value: number;
        tone: Tone;
    }[];
};
