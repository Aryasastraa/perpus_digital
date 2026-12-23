import type { RankedBarsData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

/**
 * A short ranked list with a bar behind each row.
 *
 * ⚠️ The bar is scaled by whoever built the payload, not here — "share of the
 * pool" and "share of the top row" are different questions and each widget
 * knows which one it is asking. Deciding it in the component would force one
 * answer on both.
 */
export const RankedBarsWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as RankedBarsData;

    return (
        <WidgetShell widget={widget}>
            {data.caption ? (
                <p className="-mt-1 mb-3 text-xs text-muted-foreground">
                    {data.caption}
                </p>
            ) : null}

            {data.items.length > 0 ? (
                <ul className="space-y-3">
                    {data.items.map((item) => (
                        <li key={item.label}>
                            <div className="flex items-baseline justify-between gap-3 text-sm">
                                <span className="truncate">{item.label}</span>
                                <span className="shrink-0 tabular-nums">
                                    {item.value.toLocaleString('en-US')}
                                    {item.suffix ? (
                                        <span className="ml-1.5 text-xs text-muted-foreground">
                                            ({item.suffix})
                                        </span>
                                    ) : null}
                                </span>
                            </div>
                            <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full bg-primary/70"
                                    style={{
                                        // A non-zero row always keeps a sliver,
                                        // so "a few" never draws as "none".
                                        width:
                                            item.value > 0
                                                ? `${Math.max(item.percent, 2)}%`
                                                : '0%',
                                    }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    {data.empty ?? 'Nothing to show.'}
                </p>
            )}
        </WidgetShell>
    );
};
