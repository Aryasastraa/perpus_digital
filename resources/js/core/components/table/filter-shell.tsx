import type { ReactNode } from 'react';

/**
 * The bordered box a toolbar filter sits in: its label, the divider, and the
 * control.
 *
 * ⚠️ **Extracted because copying the class string did not hold.** A second
 * filter drew the same box from its own copy of the chrome and still came out
 * wider than the selects beside it — the classes matched, but shadcn's
 * `SelectTrigger` appends its chevron *outside* the width the trigger is given,
 * so a plain button with the same `w-36` and its own chevron inside renders a
 * different size. Two implementations of one control cannot be lined up by eye.
 */
export const FilterShell = ({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) => (
    <div className="flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 transition-colors hover:border-brand-accent/50">
        <span className="text-xs font-semibold tracking-wide whitespace-nowrap text-slate-400 uppercase">
            {label}
        </span>
        <div className="h-3.5 w-px bg-slate-200" />
        {children}
    </div>
);

/**
 * The class list a filter's control uses, so they are one height and one width.
 *
 * ⚠️ The chevron is **not** included: `SelectTrigger` adds its own after this
 * box, so any control drawing its chevron inside must add the same 16px and gap
 * back or it will not match.
 */
export const FILTER_CONTROL =
    'h-7 border-0 bg-transparent p-0 text-sm font-medium text-brand-primary shadow-none ring-0 focus:ring-0';
