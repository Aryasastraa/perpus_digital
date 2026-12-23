import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/core/components/ui/table';
import type { PreviewResult } from '../types';

type Props = {
    preview: PreviewResult;
    previewRows: number;
};

/**
 * ⚠️ Built on the `Table` primitives rather than `DataTable`. That component is
 * for a server-paginated listing: its filters and sorts issue Inertia visits,
 * which here would navigate away from the query the user is still assembling.
 * This is a fixed sample of at most fifty rows and holds no state at all.
 */
export const PreviewTable = ({ preview, previewRows }: Props) => {
    // ⚠️ No loading or empty-preview branch: the card that renders this is
    // absent until a preview has actually returned, so both states belong to
    // the page rather than here.
    if (preview.total === 0) {
        return (
            <p className="text-xs text-slate-400 italic">
                No rows match these conditions.
            </p>
        );
    }

    return (
        <div className="space-y-2">
            <p className="text-xs text-slate-500">
                Showing {Math.min(preview.rows.length, previewRows)} of{' '}
                {preview.total} rows
            </p>

            {/* Wide sheets are normal here, so the table scrolls rather than
                the page. */}
            <div className="overflow-x-auto rounded-md border border-slate-200">
                <Table>
                    <TableHeader>
                        <TableRow>
                            {preview.columns.map((column) => (
                                <TableHead key={column.key}>
                                    {column.label}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {preview.rows.map((row, index) => (
                            <TableRow key={index}>
                                {preview.columns.map((column) => (
                                    <TableCell
                                        key={column.key}
                                        className="align-top text-xs whitespace-pre-line"
                                    >
                                        {row[column.key] || '—'}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </div>
    );
};
