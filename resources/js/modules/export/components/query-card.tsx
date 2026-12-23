import { Database } from 'lucide-react';
import { SectionCard } from '@/core/components/section-card';
import type {
    Condition,
    DatasetOption,
    ExportField,
    ValueOption,
} from '../types';
import { AddConditionSelect } from './add-condition-select';
import { ConditionRow } from './condition-row';
import { DatasetSelect } from './dataset-select';

type Props = {
    datasets: DatasetOption[];
    dataset: string | null;
    onDataset: (key: string) => void;
    conditions: Condition[];
    fields: ExportField[];
    optionsFor: (field: string) => ValueOption[];
    /** Stable across renders; handed straight to each row. */
    onLoadOptions: (field: string) => void;
    onAdd: (field: ExportField) => void;
    onChange: (id: string, patch: Partial<Omit<Condition, 'id'>>) => void;
    onRemove: (id: string) => void;
};

/**
 * The query, written as a sentence.
 *
 * ⚠️ Dataset and conditions are **one** card, laid out as `SELECT … FROM …
 * WHERE …`. They were two separate controls — a dataset dropdown floating in a
 * toolbar, conditions in a card below — which read as two unrelated settings
 * rather than as one question. The keywords do the explaining that a heading
 * called "Conditions" could not: `FROM` says what the dropdown beside it
 * chooses, and `AND` says the clauses narrow rather than widen.
 *
 * ⚠️ `SELECT *` is fixed rather than listing the chosen columns. The columns
 * are picked in the panel below, and echoing them here would put the same
 * answer in two places — one of which would be a lie the moment the list grew
 * past what fits on a line.
 */
export const QueryCard = ({
    datasets,
    dataset,
    onDataset,
    conditions,
    fields,
    optionsFor,
    onLoadOptions,
    onAdd,
    onChange,
    onRemove,
}: Props) => {
    const filterable = fields.filter((field) => field.filterable);

    return (
        <SectionCard icon={Database} title="Query">
            <div className="space-y-2.5">
                <div
                    className="flex flex-wrap items-center gap-2.5"
                    data-tour="export-dataset"
                >
                    <Keyword>SELECT</Keyword>
                    <span className="font-mono text-sm text-slate-400">*</span>
                    <Keyword>FROM</Keyword>
                    <DatasetSelect
                        datasets={datasets}
                        value={dataset}
                        onChange={onDataset}
                    />
                </div>

                {conditions.map((condition, index) => (
                    <div
                        key={condition.id}
                        className="flex flex-wrap items-center gap-2.5"
                    >
                        {/* ⚠️ WHERE on the first clause, AND on the rest — the
                            grammar is what tells the reader every clause
                            narrows the result. There is deliberately no OR. */}
                        <Keyword>{index === 0 ? 'WHERE' : 'AND'}</Keyword>
                        <ConditionRow
                            condition={condition}
                            fields={filterable}
                            options={optionsFor(condition.field)}
                            onLoadOptions={onLoadOptions}
                            onChange={(patch) => onChange(condition.id, patch)}
                            onRemove={() => onRemove(condition.id)}
                        />
                    </div>
                ))}

                <div
                    className="flex flex-wrap items-center gap-2.5"
                    data-tour="export-conditions"
                >
                    <Keyword>
                        {conditions.length === 0 ? 'WHERE' : 'AND'}
                    </Keyword>
                    <AddConditionSelect fields={filterable} onAdd={onAdd} />
                    {conditions.length === 0 && (
                        <span className="text-xs text-slate-400 italic">
                            optional — without it, every row you can see is
                            exported
                        </span>
                    )}
                </div>
            </div>
        </SectionCard>
    );
};

/**
 * ⚠️ A fixed width, so the keywords line up into a left column however long the
 * word is. Ragged keywords read as unrelated rows rather than as one statement.
 */
const Keyword = ({ children }: { children: string }) => (
    <span className="w-16 shrink-0 font-mono text-xs font-semibold tracking-wide text-brand-primary/40 uppercase">
        {children}
    </span>
);
