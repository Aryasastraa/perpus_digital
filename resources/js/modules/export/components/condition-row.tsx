import { X } from 'lucide-react';
import { ComboboxField } from '@/core/components/form/combobox-field';
import { SelectField } from '@/core/components/form/select-field';
import { TableActionButton } from '@/core/components/table/table-action-button';
import type { Condition, ExportField, ValueOption } from '../types';
import { ValueInput } from './value-input';

type Props = {
    condition: Condition;
    fields: ExportField[];
    options: ValueOption[];
    onLoadOptions: (field: string) => void;
    onChange: (patch: Partial<Omit<Condition, 'id'>>) => void;
    onRemove: () => void;
};

export const ConditionRow = ({
    condition,
    fields,
    options,
    onLoadOptions,
    onChange,
    onRemove,
}: Props) => {
    const field = fields.find((f) => f.key === condition.field);

    if (!field) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-2">
            <ComboboxField
                name={`${condition.id}-field`}
                value={condition.field}
                className="w-52"
                options={fields.map((option) => ({
                    value: option.key,
                    label: `${option.group} · ${option.label}`,
                }))}
                onChange={(next) => {
                    const chosen = fields.find((f) => f.key === next);

                    // ⚠️ Operator and value are reset together with the field.
                    // Keeping either would leave a clause like "birth date
                    // contains male" — accepted by the form, refused by the
                    // server, and confusing in between.
                    onChange({
                        field: next,
                        operator: chosen?.operators[0]?.value ?? 'is',
                        value: null,
                    });
                }}
            />

            <SelectField
                name={`${condition.id}-operator`}
                value={condition.operator}
                className="w-44"
                options={field.operators.map((operator) => ({
                    value: operator.value,
                    label: operator.label,
                }))}
                onChange={(next) => onChange({ operator: next, value: null })}
            />

            <ValueInput
                field={field}
                operator={condition.operator}
                value={condition.value}
                options={options}
                onLoadOptions={onLoadOptions}
                onChange={(value) => onChange({ value })}
            />

            <TableActionButton
                icon={<X className="h-4 w-4" />}
                tooltip="Remove condition"
                color="red"
                onClick={onRemove}
            />
        </div>
    );
};
