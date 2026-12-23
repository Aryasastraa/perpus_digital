import { ComboboxField } from '@/core/components/form/combobox-field';
import type { ExportField } from '../types';

type Props = {
    fields: ExportField[];
    onAdd: (field: ExportField) => void;
};

/**
 * ⚠️ A select rather than a button that then asks: the first thing a new clause
 * needs is its field, so asking for it up front saves a step and never leaves a
 * half-built row on screen.
 */
export const AddConditionSelect = ({ fields, onAdd }: Props) => (
    <ComboboxField
        name="add-condition"
        value=""
        className="w-64"
        placeholder="+ Add condition"
        options={fields.map((field) => ({
            value: field.key,
            label: `${field.group} · ${field.label}`,
        }))}
        onChange={(key) => {
            const field = fields.find((f) => f.key === key);

            if (field) {
                onAdd(field);
            }
        }}
    />
);
