import { useEffect } from 'react';
import { ComboboxField } from '@/core/components/form/combobox-field';
import { DateField } from '@/core/components/form/date-field';
import { InputField } from '@/core/components/form/input-field';
import { Badge } from '@/core/components/ui/badge';
import { dateRangeFor } from '@/core/lib/date-ranges';
import { LIST_OPERATORS, RANGE_OPERATORS, UNARY_OPERATORS } from '../types';
import type { ExportField, ValueOption } from '../types';

type Props = {
    field: ExportField;
    operator: string;
    value: unknown;
    options: ValueOption[];
    /** Stable across renders — see the effect below. */
    onLoadOptions: (field: string) => void;
    onChange: (value: unknown) => void;
};

/**
 * The third control of a condition row: what to compare against.
 *
 * Which control appears is decided by the field's *type*, never typed free-hand
 * for relations and enums — that is what makes permission-filtered options the
 * only reachable values.
 */
export const ValueInput = ({
    field,
    operator,
    value,
    options,
    onLoadOptions,
    onChange,
}: Props) => {
    const needsOptions = field.hasOptions;

    // ⚠️ Keyed on the field, and `onLoadOptions` must be a stable reference —
    // an inline arrow here would make this effect fire on every render.
    useEffect(() => {
        if (needsOptions) {
            onLoadOptions(field.key);
        }
    }, [needsOptions, field.key, onLoadOptions]);

    if (UNARY_OPERATORS.includes(operator)) {
        return null;
    }

    if (RANGE_OPERATORS.includes(operator)) {
        const pair = Array.isArray(value) ? (value as string[]) : ['', ''];
        const setHalf = (index: 0 | 1) => (next: string) =>
            onChange(
                index === 0 ? [next, pair[1] ?? ''] : [pair[0] ?? '', next],
            );

        return (
            <div className="flex items-center gap-2">
                <RangeHalf
                    field={field}
                    name={`${field.key}-from`}
                    value={pair[0] ?? ''}
                    onChange={setHalf(0)}
                />
                <span className="text-xs text-slate-500">and</span>
                <RangeHalf
                    field={field}
                    name={`${field.key}-to`}
                    value={pair[1] ?? ''}
                    onChange={setHalf(1)}
                />
            </div>
        );
    }

    if (needsOptions) {
        const selected = Array.isArray(value)
            ? (value as string[])
            : value
              ? [String(value)]
              : [];
        const isList = LIST_OPERATORS.includes(operator);

        return (
            <div className="flex flex-wrap items-center gap-1.5">
                <ComboboxField
                    name={field.key}
                    value={isList ? '' : (selected[0] ?? '')}
                    options={options}
                    placeholder={isList ? 'Add a value…' : 'Choose a value'}
                    className="w-56"
                    onChange={(next) =>
                        onChange(
                            isList
                                ? Array.from(new Set([...selected, next]))
                                : next,
                        )
                    }
                />

                {/* ⚠️ Chosen values stay visible as removable badges. A
                    multi-value clause whose selections are hidden inside the
                    dropdown reads as an empty filter. */}
                {isList &&
                    selected.map((chosen) => (
                        <Badge
                            key={chosen}
                            variant="secondary"
                            className="cursor-pointer gap-1"
                            onClick={() =>
                                onChange(selected.filter((s) => s !== chosen))
                            }
                        >
                            {options.find((o) => o.value === chosen)?.label ??
                                chosen}
                            <span className="text-slate-400">×</span>
                        </Badge>
                    ))}
            </div>
        );
    }

    if (field.type === 'date') {
        return (
            <DateField
                name={field.key}
                range={dateRangeFor(field.key)}
                value={typeof value === 'string' ? value : ''}
                onChange={onChange}
                className="w-56"
            />
        );
    }

    return (
        <InputField
            name={field.key}
            type={
                field.type === 'number' || operator === 'in_last_days'
                    ? 'number'
                    : 'text'
            }
            value={value === null || value === undefined ? '' : String(value)}
            onChange={onChange}
            placeholder={operator === 'in_last_days' ? 'days' : 'value'}
            className="w-56"
        />
    );
};

const RangeHalf = ({
    field,
    name,
    value,
    onChange,
}: {
    field: ExportField;
    name: string;
    value: string;
    onChange: (value: string) => void;
}) =>
    field.type === 'date' ? (
        <DateField
            name={name}
            range={dateRangeFor(field.key)}
            value={value}
            onChange={onChange}
            className="w-36"
        />
    ) : (
        <InputField
            name={name}
            type="number"
            value={value}
            onChange={onChange}
            className="w-36"
        />
    );
