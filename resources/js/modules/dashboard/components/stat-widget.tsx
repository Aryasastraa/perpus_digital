import { Link } from '@inertiajs/react';
import { TrendingDown, TrendingUp } from 'lucide-react';
import type { StatData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

export const StatWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as StatData;

    const body = (
        <WidgetShell widget={widget}>
            <p className="text-3xl font-semibold tabular-nums">{data.value}</p>
            {data.caption ? (
                <p className="mt-1 text-xs text-muted-foreground">
                    {data.caption}
                </p>
            ) : null}
            <Delta percent={data.delta_percent} />
        </WidgetShell>
    );

    return data.href ? (
        <Link href={data.href} className="block">
            {body}
        </Link>
    ) : (
        body
    );
};

/**
 * ⚠️ `undefined` means this widget does not compare periods at all; `null`
 * means it does, but the previous period was empty. Different states, so they
 * must not print the same thing — a rise from nothing is not "+100%".
 */
export const Delta = ({ percent }: { percent?: number | null }) => {
    if (percent === undefined) {
        return null;
    }

    if (percent === null) {
        return (
            <p className="mt-1 text-xs text-muted-foreground">
                no prior data to compare
            </p>
        );
    }

    const up = percent >= 0;
    const Icon = up ? TrendingUp : TrendingDown;

    return (
        <p
            className={
                up
                    ? 'mt-1 flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400'
                    : 'mt-1 flex items-center gap-1 text-xs font-medium text-rose-600 dark:text-rose-400'
            }
        >
            <Icon className="size-3.5" />
            {up ? '+' : ''}
            {percent}% vs previous period
        </p>
    );
};
