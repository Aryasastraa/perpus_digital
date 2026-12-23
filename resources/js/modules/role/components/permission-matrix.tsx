import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import { Checkbox } from '@/core/components/ui/checkbox';
import { Label } from '@/core/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/core/components/ui/tooltip';
import type { MatrixGroup, MatrixModule } from '../types';

type Props = {
    matrix: MatrixGroup[];
    selected: string[];
    onChange: (permissions: string[]) => void;
    ungrantable?: string[];
    disabled?: boolean;
};

/**
 * Deal the cards into `count` columns, each time into whichever is shortest.
 *
 * ⚠️ Height is **estimated from the permission count**, not measured. Measuring
 * would mean render, read, re-render; every checkbox row is the same height, so
 * counting them predicts a card's height closely enough to keep the columns
 * level — and being a little off just means one column ends slightly longer.
 *
 * ⚠️ Order is preserved within a column, so reading down a column still follows
 * the order the server sent.
 */
const balance = (modules: MatrixModule[], count: number): MatrixModule[][] => {
    const columns: MatrixModule[][] = Array.from({ length: count }, () => []);
    const heights = new Array<number>(count).fill(0);

    modules.forEach((module) => {
        const shortest = heights.indexOf(Math.min(...heights));

        columns[shortest].push(module);

        // The card's own header and border, plus one row per permission.
        heights[shortest] += 2 + module.permissions.length;
    });

    return columns;
};

export const PermissionMatrix = ({
    matrix,
    selected,
    onChange,
    ungrantable = [],
    disabled = false,
}: Props) => {
    const has = (permission: string) => selected.includes(permission);
    const blocked = (permission: string) => ungrantable.includes(permission);

    const toggle = (permission: string) => {
        onChange(
            has(permission)
                ? selected.filter((p) => p !== permission)
                : [...selected, permission],
        );
    };

    const toggleModule = (module: MatrixModule) => {
        const names = module.permissions
            .map((p) => p.name)
            .filter((name) => !blocked(name));

        onChange(
            names.every(has)
                ? selected.filter((p) => !names.includes(p))
                : [...new Set([...selected, ...names])],
        );
    };

    /*
     * ⚠️ One card, drawn from a function so the three balanced columns below
     * all render it identically. Inlining it per column is how they would
     * drift apart.
     */
    const card = (module: MatrixModule) => {
        const names = module.permissions.map((p) => p.name);
        const on = names.filter(has).length;

        return (
            <div
                key={module.key}
                className="rounded-md border border-slate-100"
            >
                <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-3 py-2">
                    <div className="min-w-0">
                        <div className="flex items-center gap-2">
                            <span className="text-sm font-medium text-brand-primary">
                                {module.name}
                            </span>
                            {on > 0 && (
                                <Badge variant="secondary">
                                    {on}/{names.length}
                                </Badge>
                            )}
                        </div>
                        {module.description && (
                            <p className="mt-0.5 text-[11px] text-slate-500">
                                {module.description}
                            </p>
                        )}
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        disabled={disabled}
                        onClick={() => toggleModule(module)}
                    >
                        {on === names.length ? 'Clear all' : 'Select all'}
                    </Button>
                </div>

                <div className="grid gap-2.5 px-3 py-3">
                    {module.permissions.map((permission, index) => {
                        const isBlocked = blocked(permission.name);
                        const fieldId = `${module.key}-${permission.name}`;

                        /*
                         * ⚠️ Drawn on the **first** permission of each borrowed
                         * run, so a group carries one heading rather than one
                         * per row. The server already orders them together;
                         * comparing with the previous entry is what turns that
                         * ordering into a visible break.
                         */
                        const startsSection =
                            permission.section !== undefined &&
                            permission.section !==
                                module.permissions[index - 1]?.section;

                        const field = (
                            <div className="flex items-start gap-2">
                                <Checkbox
                                    id={fieldId}
                                    checked={has(permission.name)}
                                    disabled={disabled || isBlocked}
                                    onCheckedChange={() =>
                                        toggle(permission.name)
                                    }
                                    className="mt-0.5"
                                />
                                <Label
                                    htmlFor={fieldId}
                                    className="grid gap-0.5 font-normal"
                                >
                                    <span>{permission.label}</span>
                                    <span className="font-mono text-xs text-muted-foreground">
                                        {permission.name}
                                    </span>
                                </Label>
                            </div>
                        );

                        const row = isBlocked ? (
                            <Tooltip>
                                <TooltipTrigger asChild>
                                    <div className="opacity-50">{field}</div>
                                </TooltipTrigger>
                                <TooltipContent>
                                    You cannot grant a permission you do not
                                    hold yourself.
                                </TooltipContent>
                            </Tooltip>
                        ) : (
                            field
                        );

                        return (
                            <div key={fieldId}>
                                {startsSection && (
                                    <p className="mb-2 border-t border-slate-100 pt-2.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                                        {permission.section}
                                    </p>
                                )}
                                {row}
                            </div>
                        );
                    })}
                </div>
            </div>
        );
    };

    return (
        /*
         * ⚠️ **Columns balanced here, not by CSS.** Three approaches failed
         * first, and each failure is why this one looks over-built:
         *
         * `columns-3` across the whole page streamed cards past group
         * boundaries, so one group's heading sat atop column one while another group's cards appeared
         * in column two under no heading at all.
         *
         * A grid per group fixed that but gave every card in a row the height
         * of the tallest — a four-checkbox card beside a ten-checkbox
         * one left white space taller than the card itself.
         *
         * `columns-*` per group packed tightly but **split cards down the
         * middle**: `break-inside-avoid` is advisory, and the browser ignores
         * it once a card is taller than the room left, so Role ended half in
         * one column and "Delete users" appeared without its checkbox.
         *
         * Dealing the cards into columns shortest-first is the only version
         * that holds all three: a heading keeps its cards, the columns end
         * roughly level, and a card cannot split because each column is its
         * own flex stack.
         */
        <div className="space-y-6">
            {matrix.map((group) => (
                <section key={group.group}>
                    <h3 className="mb-2.5 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        {group.group}
                    </h3>

                    <div className="grid items-start gap-x-6 lg:grid-cols-2 xl:grid-cols-3">
                        {balance(group.modules, 3).map((column, index) => (
                            <div key={index} className="flex flex-col gap-2.5">
                                {column.map(card)}
                            </div>
                        ))}
                    </div>
                </section>
            ))}
        </div>
    );
};
