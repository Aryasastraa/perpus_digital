import type { BarChartData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

/**
 * Buckets across the selected period, optionally stacked by segment.
 *
 * Drawn with plain divs rather than a charting library: the whole chart is a
 * few stacked rectangles per bucket, which CSS already does.
 *
 * The bar count is not fixed — the backend may bucket by day or by month — so
 * anything sized for exactly six bars has to degrade rather than overflow,
 * which is what the thresholds below are for.
 */
export const BarChartWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as BarChartData;
    const colors = Object.fromEntries(
        data.legend.map((entry) => [entry.key, entry.color]),
    );
    const fallback = data.legend[0]?.color ?? '#94a3b8';
    const peak = Math.max(...data.series.map((point) => point.total), 1);

    // Past these counts the per-bar decoration stops paying for itself; both
    // fall back to the hover tooltip, which carries the same information.
    const showValues = data.series.length <= 12;
    const labelEvery = Math.ceil(data.series.length / 12);

    if (data.series.length === 0) {
        return (
            <WidgetShell widget={widget}>
                <p className="py-12 text-center text-sm text-muted-foreground">
                    Nothing to show for this period.
                </p>
            </WidgetShell>
        );
    }

    return (
        <WidgetShell widget={widget}>
            <div className="flex h-56 items-end gap-1 border-b pb-0 sm:gap-2">
                {data.series.map((point, index) => (
                    <div
                        key={index}
                        className="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5"
                    >
                        <span className="text-xs font-medium text-muted-foreground tabular-nums">
                            {showValues && point.total > 0
                                ? point.total.toLocaleString('en-US')
                                : ''}
                        </span>

                        <div
                            className="flex w-full max-w-16 flex-col justify-end overflow-hidden rounded-t-sm transition-opacity group-hover:opacity-80"
                            style={{
                                // ⚠️ A bucket with no applications keeps a
                                // hairline, so "zero" never renders identically
                                // to "this day is missing from the data".
                                height: `${Math.max((point.total / peak) * 100, 1.5)}%`,
                                background:
                                    point.total === 0 ? '#e2e8f0' : undefined,
                            }}
                            title={`${point.label} ${point.sublabel}: ${point.total}`}
                        >
                            {point.segments ? (
                                point.segments.map((segment) => (
                                    <Segment
                                        key={segment.key}
                                        value={segment.value}
                                        total={point.total}
                                        color={colors[segment.key] ?? fallback}
                                    />
                                ))
                            ) : (
                                <Segment
                                    value={point.total}
                                    total={point.total}
                                    color={fallback}
                                />
                            )}
                        </div>
                    </div>
                ))}
            </div>

            {/* Every bar keeps its column so labels stay aligned; only the text thins out. */}
            <div className="mt-2 flex gap-1 sm:gap-2">
                {data.series.map((point, index) => (
                    <div key={index} className="min-w-0 flex-1 text-center">
                        {index % labelEvery === 0 && (
                            <>
                                <p className="truncate text-xs font-medium">
                                    {point.label}
                                </p>
                                <p className="text-[10px] text-muted-foreground">
                                    {point.sublabel}
                                </p>
                            </>
                        )}
                    </div>
                ))}
            </div>

            <div className="mt-4 flex justify-center gap-4 border-t pt-3">
                {data.legend.map((entry) => (
                    <span
                        key={entry.key}
                        className="flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <span
                            className="size-2 rounded-full"
                            style={{
                                background: entry.color,
                            }}
                        />
                        {entry.label}
                    </span>
                ))}
            </div>
        </WidgetShell>
    );
};

const Segment = ({
    value,
    total,
    color,
}: {
    value: number;
    total: number;
    color: string;
}) => {
    if (value <= 0 || total <= 0) {
        return null;
    }

    return (
        <div
            style={{ height: `${(value / total) * 100}%`, background: color }}
        />
    );
};
