export type FieldType =
    'string' | 'number' | 'date' | 'bool' | 'enum' | 'relation';

export type OperatorOption = {
    value: string;
    label: string;
};

export type ExportField = {
    key: string;
    label: string;
    group: string;
    type: FieldType;
    filterable: boolean;
    multiline: boolean;
    hasOptions: boolean;
    operators: OperatorOption[];
};

export type ValueOption = {
    value: string;
    label: string;
};

export type Condition = {
    /** Stable across re-renders so a row keeps focus while being edited. */
    id: string;
    field: string;
    operator: string;
    value: unknown;
};

export type DatasetOption = {
    key: string;
    label: string;
    /** Heading in the dropdown — mirrors the owning module's sidebar group. */
    group: string;
};

export type ExportLimits = {
    maxRows: number;
    previewRows: number;
};

export type PreviewResult = {
    total: number;
    columns: { key: string; label: string }[];
    rows: Record<string, string>[];
};

/**
 * Operators that take no value at all, and those that take a list.
 *
 * Mirrors `Operator::isUnary()` / `isList()` on the server. The server is
 * the authority — this only decides what to render.
 */
export const UNARY_OPERATORS = [
    'is_empty',
    'is_not_empty',
    'is_true',
    'is_false',
];

export const LIST_OPERATORS = ['is_any_of'];

export const RANGE_OPERATORS = ['between'];
