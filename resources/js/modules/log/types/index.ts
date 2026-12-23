export type LogLevel = 'info' | 'warning' | 'error';

export type LogRow = {
    id: number;
    level: LogLevel;
    level_label: string;
    event: string;
    event_label: string;
    message: string;
    user: string | null;
    method: string | null;
    path: string | null;
    status: number | null;
    ip: string | null;
    module: string | null;
    context: Record<string, unknown> | null;
    created_at: string | null;
};

export type SelectOption = { value: string; label: string };

/**
 * What this environment is recording, so the screen can say what it is *not*
 * showing rather than letting an empty Info filter read as "nothing happened".
 */
export type Threshold = {
    level: LogLevel;
    label: string;
    environment: string;
};

export type { Paginated } from '@/core/components/table/data-table-pagination';
