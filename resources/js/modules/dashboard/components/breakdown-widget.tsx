import type { BreakdownData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

const TONES: Record<string, string> = {
    neutral: 'text-foreground',
    warning: 'text-amber-600 dark:text-amber-400',
    negative: 'text-rose-600 dark:text-rose-400',
    positive: 'text-emerald-600 dark:text-emerald-400',
};

const DOTS: Record<string, string> = {
    neutral: 'bg-muted-foreground/40',
    warning: 'bg-amber-500',
    negative: 'bg-rose-500',
    positive: 'bg-emerald-500',
};

/**
 * One headline number split into a few urgency bands.
 *
 * ⚠️ Tone is carried in the payload rather than derived from position, because
 * "already expired" is worse than "within 90 days" for reasons the component
 * cannot know. The widget that owns the numbers owns what they mean.
 */
export const BreakdownWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as BreakdownData;

    return (
        <WidgetShell widget={widget}>
            <p className="text-3xl font-semibold tabular-nums">
                {data.total.toLocaleString('en-US')}
            </p>
            {data.caption ? (
                <p className="mt-1 text-xs text-muted-foreground">
                    {data.caption}
                </p>
            ) : null}

            <ul className="mt-4 space-y-2.5 border-t pt-3">
                {data.rows.map((row) => (
                    <li
                        key={row.label}
                        className="flex items-center justify-between gap-3 text-sm"
                    >
                        <span className="flex items-center gap-2">
                            <span
                                className={`size-2 rounded-full ${DOTS[row.tone] ?? DOTS.neutral}`}
                            />
                            {row.label}
                        </span>
                        <span
                            className={`font-medium tabular-nums ${TONES[row.tone] ?? TONES.neutral}`}
                        >
                            {row.value.toLocaleString('en-US')}
                        </span>
                    </li>
                ))}
            </ul>
        </WidgetShell>
    );
};
