import { Link } from '@inertiajs/react';
import type { ListData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

/**
 * A short list of rows — "expiring soon", "scheduled today".
 *
 * ⚠️ An empty list still renders the panel, with its `empty` line. Nothing to
 * show and not allowed to look are different states, and only the first one
 * belongs on screen: the second is handled by the widget never being sent.
 */
export const ListWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as ListData;

    return (
        <WidgetShell widget={widget}>
            {data.items.length > 0 ? (
                <ul className="divide-y">
                    {data.items.map((item) => {
                        const row = (
                            <div className="flex items-baseline justify-between gap-3 py-2.5">
                                <span className="truncate text-sm font-medium">
                                    {item.label}
                                </span>
                                {item.meta ? (
                                    <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                        {item.meta}
                                    </span>
                                ) : null}
                            </div>
                        );

                        return (
                            <li key={item.id}>
                                {item.href ? (
                                    <Link
                                        href={item.href}
                                        className="block hover:text-primary"
                                    >
                                        {row}
                                    </Link>
                                ) : (
                                    row
                                )}
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    {data.empty ?? 'Nothing to show.'}
                </p>
            )}
        </WidgetShell>
    );
};
