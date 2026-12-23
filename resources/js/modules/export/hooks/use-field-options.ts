import { useCallback, useMemo, useRef, useState } from 'react';
import type { ValueOption } from '../types';

type Cache = {
    /** Which dataset these options belong to. */
    dataset: string | null;
    options: Record<string, ValueOption[]>;
};

/**
 * Values a relation or enum field may be filtered by.
 *
 * Always fetched, never assembled here. The server filters the list by what
 * the user may see, so nobody can read the names of records out of reach simply
 * by opening a filter dropdown.
 *
 * The dataset is stored *inside* the cache rather than watched by an effect.
 * Options belong to one dataset, so a cache carrying the wrong key is empty by
 * definition — no clearing step to forget.
 */
export const useFieldOptions = (dataset: string | null) => {
    const [cache, setCache] = useState<Cache>({ dataset, options: {} });

    /**
     * Fields already asked for, so one rendered twice in a tick fetches once.
     *
     * A ref, and it has to be. This was a `requested` array inside the cache
     * state, claimed through a `setCache` updater and then read back on the
     * next line — but React batches updaters, so the read always saw the value
     * from *before* the claim. Every load bailed out and no dropdown ever
     * filled. A ref is written synchronously, which is what a claim needs.
     */
    const requested = useRef(new Map<string, Set<string>>());

    // Memoised, or `optionsFor` gets a new identity every render and the
    // effect in `ValueInput` that depends on it fires in a loop.
    const current = useMemo(
        () => (cache.dataset === dataset ? cache.options : {}),
        [cache, dataset],
    );

    const load = useCallback(
        async (field: string) => {
            if (!dataset) {
                return;
            }

            const claimed = requested.current.get(dataset) ?? new Set<string>();

            if (claimed.has(field)) {
                return;
            }

            claimed.add(field);
            requested.current.set(dataset, claimed);

            const response = await fetch(
                `/export/${dataset}/field/${field}/options`,
                { headers: { Accept: 'application/json' } },
            );

            if (!response.ok) {
                // Let a later render try again — a failed fetch is not an answer.
                claimed.delete(field);

                return;
            }

            const body = (await response.json()) as { options: ValueOption[] };

            setCache((existing) => {
                const base =
                    existing.dataset === dataset ? existing.options : {};

                return {
                    dataset,
                    options: { ...base, [field]: body.options },
                };
            });
        },
        [dataset],
    );

    const optionsFor = useCallback(
        (field: string) => current[field] ?? [],
        [current],
    );

    return { load, optionsFor };
};
