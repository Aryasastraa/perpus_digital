import { useMemo } from 'react';
import { CheckboxField } from '@/core/components/form/checkbox-field';
import { Button } from '@/core/components/ui/button';
import type { ExportField } from '../types';

type Props = {
    fields: ExportField[];
    selected: string[];
    onToggle: (key: string) => void;
    onSetAll: (keys: string[]) => void;
};

export const FieldPicker = ({
    fields,
    selected,
    onToggle,
    onSetAll,
}: Props) => {
    const groups = useMemo(() => {
        const map = new Map<string, ExportField[]>();

        for (const field of fields) {
            const bucket = map.get(field.group) ?? [];

            bucket.push(field);
            map.set(field.group, bucket);
        }

        return [...map.entries()];
    }, [fields]);

    return (
        <div className="space-y-4">
            <div className="flex items-center gap-3">
                <span className="text-xs text-slate-500">
                    {selected.length} of {fields.length} columns
                </span>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => onSetAll(fields.map((f) => f.key))}
                >
                    Select all
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => onSetAll([])}
                >
                    Clear
                </Button>
            </div>

            {/* ⚠️ CSS columns, not a grid. A grid puts every group in a cell
                of the same height, so a group with one checkbox reserves
                as much room as one with fourteen, and the panel is mostly
                empty space. Columns let the groups flow one after another and
                break wherever the column ends.

                ⚠️ `break-inside-avoid` on each group, or a heading is left
                stranded at the foot of a column with its checkboxes in the
                next one. */}
            <div className="gap-x-6 sm:columns-2 lg:columns-3">
                {groups.map(([group, groupFields]) => (
                    <div
                        key={group}
                        className="mb-5 break-inside-avoid space-y-1.5"
                    >
                        <p className="text-[11px] font-semibold tracking-wide text-brand-primary uppercase">
                            {group}
                        </p>

                        {groupFields.map((field) => (
                            <CheckboxField
                                key={field.key}
                                name={`column-${field.key}`}
                                label={field.label}
                                checked={selected.includes(field.key)}
                                onChange={() => onToggle(field.key)}
                            />
                        ))}
                    </div>
                ))}
            </div>
        </div>
    );
};
