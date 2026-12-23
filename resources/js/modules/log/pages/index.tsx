import type { ColumnDef } from '@tanstack/react-table';
import { useMemo, useState } from 'react';
import { DataTable } from '@/core/components/table/data-table';
import { Button } from '@/core/components/ui/button';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { LevelBadge } from '../components/level-badge';
import { LogDetail } from '../components/log-detail';
import { ThresholdNotice } from '../components/threshold-notice';
import type { LogRow, Paginated, SelectOption, Threshold } from '../types';

type Props = {
    logs: Paginated<LogRow>;
    levels: SelectOption[];
    events: SelectOption[];
    modules: SelectOption[];
    threshold: Threshold;
    filters: {
        search?: string;
        level?: string;
        event?: string;
        module?: string;
        per_page?: number;
    };
};

const SystemLogIndex = ({
    logs,
    levels,
    events,
    modules,
    threshold,
    filters,
}: Props) => {
    const [selected, setSelected] = useState<LogRow | null>(null);

    const columns = useMemo<ColumnDef<LogRow, unknown>[]>(
        () => [
            {
                accessorKey: 'created_at',
                header: 'When',
                enableSorting: true,
                cell: ({ row }) => (
                    <span className="text-sm whitespace-nowrap text-slate-600">
                        {row.original.created_at
                            ? new Date(row.original.created_at).toLocaleString()
                            : '—'}
                    </span>
                ),
            },
            {
                accessorKey: 'level',
                header: 'Level',
                enableSorting: true,
                cell: ({ row }) => (
                    <LevelBadge
                        level={row.original.level}
                        label={row.original.level_label}
                    />
                ),
            },
            {
                accessorKey: 'message',
                header: 'Message',
                cell: ({ row }) => (
                    <div className="max-w-md">
                        <p className="truncate font-medium">
                            {row.original.message}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {row.original.event_label}
                            {row.original.path && ` · ${row.original.path}`}
                        </p>
                    </div>
                ),
            },
            {
                accessorKey: 'module',
                header: 'Module',
                enableSorting: true,
                cell: ({ row }) => (
                    <span className="text-sm text-slate-600">
                        {row.original.module ?? '—'}
                    </span>
                ),
            },
            {
                accessorKey: 'user',
                header: 'User',
                cell: ({ row }) => (
                    <span className="text-sm text-slate-600">
                        {row.original.user ?? 'Unauthenticated'}
                    </span>
                ),
            },
            {
                id: 'actions',
                header: '',
                cell: ({ row }) => (
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setSelected(row.original)}
                    >
                        Details
                    </Button>
                ),
            },
        ],
        [],
    );

    return (
        <AuthenticatedLayout
            head="System Log"
            breadcrumbs={[{ title: 'System Log' }]}
        >
            <ThresholdNotice threshold={threshold} />

            <DataTable
                columns={columns}
                data={logs}
                url="/system-logs"
                filters={filters}
                tableFilters={[
                    {
                        key: 'level',
                        label: 'Level',
                        allLabel: 'All Levels',
                        options: levels,
                    },
                    {
                        key: 'event',
                        label: 'Event',
                        allLabel: 'All Events',
                        options: events,
                    },
                    {
                        key: 'module',
                        label: 'Module',
                        allLabel: 'All Modules',
                        options: modules,
                    },
                ]}
            />

            <LogDetail row={selected} onClose={() => setSelected(null)} />
        </AuthenticatedLayout>
    );
};

export default SystemLogIndex;
