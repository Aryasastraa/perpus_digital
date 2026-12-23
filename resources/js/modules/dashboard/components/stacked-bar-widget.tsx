import type { StackedBarData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

/**
 * One bar split into segments, with a legend carrying the real counts.
 *
 * The legend is the point, not the bar: a segment holding 0.4% of the total is
 * invisible but still matters, so every segment gets a legend row.
 */
export const StackedBarWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as StackedBarData;

    if (data.segments.length === 0) {
        return (
            <WidgetShell widget={widget}>
                <p className="py-8 text-center text-sm text-muted-foreground">
                    Nothing to show for this period.
                </p>
            </WidgetShell>
        );
    }

    return (
        <WidgetShell widget={widget}>
            <div className="flex items-baseline gap-2">
                <span className="text-3xl font-semibold tabular-nums">
                    {data.total.toLocaleString('en-US')}
                </span>
                <span className="text-xs text-muted-foreground">in total</span>
            </div>

            <div className="mt-3 flex h-3 overflow-hidden rounded-full bg-muted">
                {data.segments.map((segment) => (
                    <div
                        key={segment.label}
                        className="transition-opacity hover:opacity-80"
                        style={{
                            width: `${(segment.value / Math.max(data.total, 1)) * 100}%`,
                            background: segment.color,
                        }}
                        title={`${segment.label}: ${segment.value}`}
                    />
                ))}
            </div>

            <ul className="mt-4 space-y-2.5">
                {data.segments.map((segment) => (
                    <li
                        key={segment.label}
                        className="flex items-center justify-between gap-3 text-sm"
                    >
                        <span className="flex min-w-0 items-center gap-2">
                            <span
                                className="size-2.5 shrink-0 rounded-full"
                                style={{ background: segment.color }}
                            />
                            <span className="truncate">{segment.label}</span>
                        </span>
                        <span className="shrink-0 tabular-nums">
                            {segment.value.toLocaleString('en-US')}
                            <span className="ml-1.5 text-xs text-muted-foreground">
                                ({segment.percent}%)
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </WidgetShell>
    );
};
