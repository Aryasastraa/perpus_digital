import type { DonutData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

const RADIUS = 42;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;

/**
 * Source split as a donut, drawn with one SVG circle per slice.
 *
 * ⚠️ Uses `stroke-dasharray` offsets rather than arc paths: no trigonometry, no
 * charting dependency, and it degrades to a plain ring when there is one slice.
 */
export const DonutWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as DonutData;

    /*
     * ⚠️ Offsets are computed up front rather than accumulated inside the map.
     * Mutating a variable during render is exactly what breaks under React's
     * concurrent rendering — the same list can be walked twice, and the second
     * pass would start from a non-zero offset and rotate every slice.
     */
    const arcs = data.slices.reduce<
        { slice: DonutData['slices'][number]; length: number; offset: number }[]
    >((acc, slice) => {
        const previous = acc.at(-1);
        const offset = previous ? previous.offset + previous.length : 0;
        const length = (slice.value / data.total) * CIRCUMFERENCE;

        return [...acc, { slice, length, offset }];
    }, []);

    if (data.total === 0) {
        return (
            <WidgetShell widget={widget}>
                <p className="py-10 text-center text-sm text-muted-foreground">
                    No applications in this period.
                </p>
            </WidgetShell>
        );
    }

    return (
        <WidgetShell widget={widget}>
            {/*
             * ⚠️ `justify-between` with a capped width, not `justify-center`.
             * Centring left the ring and its legend floating as one clump in
             * the middle of a wide card, with dead margins either side; this
             * lets the pair spread to the card's own edges the way the other
             * panels do.
             */}
            <div className="flex flex-wrap items-center justify-between gap-6">
                <div className="relative size-36 shrink-0">
                    <svg
                        viewBox="0 0 100 100"
                        className="size-full -rotate-90"
                        role="img"
                        aria-label={`${widget.title}: ${data.total} total`}
                    >
                        {arcs.map((arc) => (
                            <circle
                                key={arc.slice.label}
                                cx="50"
                                cy="50"
                                r={RADIUS}
                                fill="none"
                                stroke={arc.slice.color}
                                strokeWidth="14"
                                strokeDasharray={`${arc.length} ${CIRCUMFERENCE - arc.length}`}
                                strokeDashoffset={-arc.offset}
                            />
                        ))}
                    </svg>
                    <div className="absolute inset-0 flex flex-col items-center justify-center">
                        <span className="text-2xl font-semibold tabular-nums">
                            {data.total.toLocaleString('en-US')}
                        </span>
                        <span className="text-[10px] text-muted-foreground">
                            Total
                        </span>
                    </div>
                </div>

                <ul className="min-w-44 flex-1 space-y-2.5">
                    {data.slices.map((slice) => (
                        <li
                            key={slice.label}
                            className="flex items-center justify-between gap-4 text-sm"
                        >
                            <span className="flex items-center gap-2">
                                <span
                                    className="size-2.5 rounded-full"
                                    style={{ background: slice.color }}
                                />
                                {slice.label}
                            </span>
                            <span className="tabular-nums">
                                {slice.value.toLocaleString('en-US')}
                                <span className="ml-1.5 text-xs text-muted-foreground">
                                    ({slice.percent}%)
                                </span>
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
        </WidgetShell>
    );
};
