import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/core/components/ui/sheet';
import type { LogRow } from '../types';
import { LevelBadge } from './level-badge';

type Props = {
    row: LogRow | null;
    onClose: () => void;
};

const Field = ({ label, value }: { label: string; value: string }) => (
    <div className="grid grid-cols-3 gap-2 py-1.5 text-sm">
        <span className="text-muted-foreground">{label}</span>
        <span className="col-span-2 break-all">{value}</span>
    </div>
);

/**
 * The whole row, including the context the table has no column for.
 *
 * ⚠️ A panel rather than an expanding row: the context is a JSON object of
 * unbounded size, and growing a table row by twenty lines pushes everything
 * below it off the screen someone is scanning.
 */
export const LogDetail = ({ row, onClose }: Props) => (
    <Sheet open={row !== null} onOpenChange={(open) => !open && onClose()}>
        <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
            {row && (
                <>
                    <SheetHeader>
                        <SheetTitle className="flex items-center gap-2">
                            <LevelBadge
                                level={row.level}
                                label={row.level_label}
                            />
                            {row.event_label}
                        </SheetTitle>
                        <SheetDescription className="text-left break-words">
                            {row.message}
                        </SheetDescription>
                    </SheetHeader>

                    <div className="mt-4 divide-y px-4 pb-6">
                        <Field label="When" value={row.created_at ?? '—'} />
                        <Field
                            label="User"
                            value={row.user ?? 'Unauthenticated'}
                        />
                        <Field label="Module" value={row.module ?? '—'} />
                        <Field
                            label="Request"
                            value={
                                row.path
                                    ? `${row.method ?? ''} ${row.path}`.trim()
                                    : 'Outside a request'
                            }
                        />
                        <Field
                            label="Status"
                            value={row.status ? String(row.status) : '—'}
                        />
                        <Field label="IP" value={row.ip ?? '—'} />

                        {row.context && (
                            <div className="pt-3">
                                <p className="mb-1.5 text-sm text-muted-foreground">
                                    Context
                                </p>
                                <pre className="overflow-x-auto rounded-md bg-muted p-3 text-xs">
                                    {JSON.stringify(row.context, null, 2)}
                                </pre>
                            </div>
                        )}
                    </div>
                </>
            )}
        </SheetContent>
    </Sheet>
);
