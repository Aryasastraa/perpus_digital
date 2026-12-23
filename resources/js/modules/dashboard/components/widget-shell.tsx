import type { ReactNode } from 'react';
import { ModuleIcon } from '@/core/components/module-icon';
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import { cn } from '@/lib/utils';
import type { Widget } from '../types';

type Props = {
    widget: Widget;
    children: ReactNode;
    /** Footnote under the body, e.g. a caveat about how the numbers were counted. */
    note?: string;
    className?: string;
};

/**
 * The frame every panel shares: title left, tinted icon right, body below.
 *
 * ⚠️ The icon sits in `CardAction`, **not** in a flex row of its own. This
 * project's `CardHeader` is a grid that only opens a second column when it
 * finds `data-slot="card-action"` inside it — so an icon placed any other way
 * silently wraps onto a second row and leaves a gap under the title. That is
 * precisely what the first version of these widgets did on screen.
 *
 * ⚠️ One shell rather than six copies of the same header. Six copies is six
 * places for the spacing to drift apart, and a dashboard whose panels are each
 * slightly different reads as unfinished even when every number is right.
 *
 * ⚠️ **Deliberately no `h-full`.** It was here so cards on one row lined up,
 * but a grid row is as tall as its tallest card — so the donut, whose content
 * is roughly half the height of the trend chart beside it, stretched to match
 * and left a block of empty white below its legend. Each card keeping its own
 * height is what puts the padding back in proportion; `items-start` on the
 * grid is what keeps the row tidy without stretching anything.
 */
export const WidgetShell = ({ widget, children, note, className }: Props) => (
    <Card className={cn('gap-4 py-5', className)}>
        <CardHeader>
            <CardTitle className="text-sm font-medium text-muted-foreground">
                {widget.title}
            </CardTitle>
            <CardAction>
                <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <ModuleIcon name={widget.icon} className="size-4" />
                </span>
            </CardAction>
        </CardHeader>
        <CardContent>
            {children}
            {note ? (
                <p className="mt-3 text-xs text-muted-foreground">{note}</p>
            ) : null}
        </CardContent>
    </Card>
);
