import { Badge } from '@/core/components/ui/badge';
import type { TableData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

/**
 * A small ranked table.
 *
 * Columns come from the payload, so the widget that owns the numbers decides
 * what to show and how to align it.
 */
export const TableWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as TableData;

    return (
        <WidgetShell widget={widget} note={data.note}>
            {data.rows.length > 0 ? (
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-xs tracking-wide text-muted-foreground uppercase">
                                {data.columns.map((column) => (
                                    <th
                                        key={column.key}
                                        className={
                                            column.align === 'right'
                                                ? 'py-2 text-right font-medium'
                                                : 'py-2 text-left font-medium'
                                        }
                                    >
                                        {column.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {data.rows.map((row, index) => (
                                <tr
                                    key={String(row.label ?? index)}
                                    className="border-b last:border-0 hover:bg-muted/40"
                                >
                                    {data.columns.map((column) => (
                                        <td
                                            key={column.key}
                                            className={
                                                column.align === 'right'
                                                    ? 'py-2.5 text-right tabular-nums'
                                                    : 'py-2.5'
                                            }
                                        >
                                            <Cell column={column} row={row} />
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    {data.empty ?? 'Nothing to show.'}
                </p>
            )}
        </WidgetShell>
    );
};

const Cell = ({
    column,
    row,
}: {
    column: TableData['columns'][number];
    row: TableData['rows'][number];
}) => {
    const value = row[column.key];

    if (column.key === 'label') {
        return (
            <span className="flex items-center gap-2">
                <span className="truncate font-medium">{String(value)}</span>
                {row.active === false ? (
                    <Badge variant="outline" className="text-[10px]">
                        inactive
                    </Badge>
                ) : null}
            </span>
        );
    }

    return (
        <>
            {typeof value === 'number'
                ? value.toLocaleString('en-US')
                : String(value)}
            {column.suffix ?? ''}
        </>
    );
};
