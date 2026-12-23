import { useCallback, useMemo, useState } from 'react';
import type { Condition, ExportField } from '../types';

let nextId = 0;
const makeId = () => `c${++nextId}`;

/**
 * The one source of truth for what is being exported: which conditions filter
 * the rows and which columns are written.
 */
export const useExportQuery = () => {
    const [conditions, setConditions] = useState<Condition[]>([]);
    const [columns, setColumns] = useState<string[]>([]);

    const addCondition = useCallback((field: ExportField) => {
        setConditions((current) => [
            ...current,
            {
                id: makeId(),
                field: field.key,
                operator: field.operators[0]?.value ?? 'is',
                value: null,
            },
        ]);
    }, []);

    const updateCondition = useCallback(
        (id: string, patch: Partial<Omit<Condition, 'id'>>) => {
            setConditions((current) =>
                current.map((condition) =>
                    condition.id === id
                        ? { ...condition, ...patch }
                        : condition,
                ),
            );
        },
        [],
    );

    const removeCondition = useCallback((id: string) => {
        setConditions((current) =>
            current.filter((condition) => condition.id !== id),
        );
    }, []);

    const toggleColumn = useCallback((key: string) => {
        setColumns((current) =>
            current.includes(key)
                ? current.filter((c) => c !== key)
                : [...current, key],
        );
    }, []);

    const reset = useCallback(() => {
        setConditions([]);
        setColumns([]);
    }, []);

    /** Conditions in the shape the server accepts — without the local id. */
    const payload = useMemo(
        () =>
            conditions.map(({ field, operator, value }) => ({
                field,
                operator,
                value,
            })),
        [conditions],
    );

    return {
        conditions,
        columns,
        payload,
        addCondition,
        updateCondition,
        removeCondition,
        toggleColumn,
        setColumns,
        reset,
    };
};
