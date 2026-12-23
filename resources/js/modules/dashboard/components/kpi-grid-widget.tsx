import { Boxes } from 'lucide-react';
import { Card, CardContent } from '@/core/components/ui/card';
import { ICONS } from '@/core/hooks/use-navigation';
import type { KpiData, Tone, Widget } from '../types';
import { Delta } from './stat-widget';

type Props = { widget: Widget };

const format = (value: number | string): string =>
    typeof value === 'number' ? value.toLocaleString('en-US') : value;

/**
 * Tinted by meaning, not for decoration: amber is work waiting on someone,
 * green is a good outcome, rose is a bad one. The tiles that demand action
 * carry their own colour so the reader does not have to search for them.
 */
const TONES: Record<Tone, string> = {
    neutral: 'bg-primary/10 text-primary',
    positive:
        'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-400',
    warning:
        'bg-amber-500/10 text-amber-600 dark:bg-amber-400/10 dark:text-amber-400',
    negative:
        'bg-rose-500/10 text-rose-600 dark:bg-rose-400/10 dark:text-rose-400',
};

/** A row of headline figures; the tiles come straight from the widget. */
export const KpiGridWidget = ({ widget }: Props) => {
    const { tiles } = widget.data as unknown as KpiData;

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {tiles.map((tile) => {
                const Icon = ICONS[tile.icon] ?? Boxes;

                return (
                    <Card key={tile.label} className="gap-0 py-5">
                        <CardContent className="px-5">
                            <div className="flex items-start justify-between gap-3">
                                <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                    {tile.label}
                                </p>
                                <span
                                    className={`flex size-8 shrink-0 items-center justify-center rounded-lg ${TONES[tile.tone]}`}
                                >
                                    <Icon className="size-4" />
                                </span>
                            </div>

                            <p className="mt-2 text-3xl font-semibold tabular-nums">
                                {format(tile.value)}
                            </p>

                            {tile.delta_percent !== undefined ? (
                                <Delta percent={tile.delta_percent} />
                            ) : (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {tile.caption}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                );
            })}
        </div>
    );
};
