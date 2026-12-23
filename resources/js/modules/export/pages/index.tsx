import { FileSpreadsheet, Play, Table2 } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { SectionCard } from '@/core/components/section-card';
import { Button } from '@/core/components/ui/button';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { FieldPicker } from '../components/field-picker';
import { PreviewTable } from '../components/preview-table';
import { QueryCard } from '../components/query-card';
import { useExportQuery } from '../hooks/use-export-query';
import { useExportRequest } from '../hooks/use-export-request';
import { useFieldOptions } from '../hooks/use-field-options';
import type { DatasetOption, ExportField, ExportLimits } from '../types';

type Props = {
    datasets: DatasetOption[];
    limits: ExportLimits;
};

const ExportIndex = ({ datasets, limits }: Props) => {
    const [dataset, setDataset] = useState<string | null>(
        datasets[0]?.key ?? null,
    );
    const [fields, setFields] = useState<ExportField[]>([]);

    const query = useExportQuery();
    const { load, optionsFor } = useFieldOptions(dataset);
    const { preview, loading, downloading, runPreview, download, setPreview } =
        useExportRequest();

    // The columns belong to one dataset, so changing it replaces them and
    // clears the query built against the old one.
    useEffect(() => {
        if (!dataset) {
            return;
        }

        let cancelled = false;

        void fetch(`/export/${dataset}/fields`, {
            headers: { Accept: 'application/json' },
        })
            .then((response) => response.json())
            .then((body: { fields: ExportField[] }) => {
                if (cancelled) {
                    return;
                }

                setFields(body.fields);
                query.reset();
                setPreview(null);

                // A sheet with no columns is not a sheet; start with the
                // first few so the screen is usable straight away.
                query.setColumns(body.fields.slice(0, 5).map((f) => f.key));
            });

        return () => {
            cancelled = true;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [dataset]);

    const body = useMemo(
        () => ({ columns: query.columns, conditions: query.payload }),
        [query.columns, query.payload],
    );

    const onPreview = useCallback(() => {
        if (dataset) {
            void runPreview(dataset, body);
        }
    }, [dataset, body, runPreview]);

    if (datasets.length === 0) {
        return (
            <AuthenticatedLayout
                head="Export"
                breadcrumbs={[{ title: 'Export' }]}
            >
                <SectionCard icon={Table2} title="Export">
                    {/* Holding `export.run` and nothing else is a valid state,
                        not a broken one: the ability grants the screen, the
                        data is granted by the modules that own it. */}
                    <p
                        className="text-xs text-slate-400 italic"
                        data-tour="export-empty"
                    >
                        There is nothing you can export yet. Access to a dataset
                        comes from the permissions you hold on the module that
                        owns the data.
                    </p>
                </SectionCard>
            </AuthenticatedLayout>
        );
    }

    return (
        <AuthenticatedLayout
            head="Export"
            breadcrumbs={[{ title: 'Export' }]}
            headerAction={
                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onPreview}
                        disabled={loading || !dataset}
                    >
                        <Play className="mr-2 h-4 w-4" />
                        {loading ? 'Checking…' : 'Run preview'}
                    </Button>

                    <Button
                        type="button"
                        disabled={
                            downloading ||
                            !dataset ||
                            query.columns.length === 0
                        }
                        onClick={() => dataset && void download(dataset, body)}
                    >
                        <FileSpreadsheet className="mr-2 h-4 w-4" />
                        {downloading ? 'Preparing…' : 'Download .xlsx'}
                    </Button>
                </div>
            }
        >
            <div className="space-y-4">
                <QueryCard
                    datasets={datasets}
                    dataset={dataset}
                    onDataset={setDataset}
                    conditions={query.conditions}
                    fields={fields}
                    optionsFor={optionsFor}
                    onLoadOptions={load}
                    onAdd={query.addCondition}
                    onChange={query.updateCondition}
                    onRemove={query.removeCondition}
                />

                <div data-tour="export-picker">
                    <SectionCard icon={Table2} title="Columns to export">
                        <FieldPicker
                            fields={fields}
                            selected={query.columns}
                            onToggle={query.toggleColumn}
                            onSetAll={query.setColumns}
                        />
                    </SectionCard>
                </div>

                {/* Absent until a preview has actually run: an empty card
                    headed "Preview" promises something the screen has not
                    delivered. */}
                {preview && (
                    <SectionCard icon={Table2} title="Preview">
                        <PreviewTable
                            preview={preview}
                            previewRows={limits.previewRows}
                        />
                    </SectionCard>
                )}
            </div>
        </AuthenticatedLayout>
    );
};

export default ExportIndex;
