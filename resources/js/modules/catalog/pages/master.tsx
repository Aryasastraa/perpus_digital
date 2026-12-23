import { useForm } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Loader2, Pencil, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { InputField } from '@/core/components/form/input-field';
import { TabStrip } from '@/core/components/tab-strip';
import { DataTable } from '@/core/components/table/data-table';
import type { Paginated } from '@/core/components/table/data-table-pagination';
import { RowActions } from '@/core/components/table/row-actions';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { Button } from '@/core/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/core/components/ui/dialog';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { useErrorToast } from '../hooks/use-error-toast';
import type { MasterRow } from '../types';

type Props = {
    type: string;
    types: { key: string; label: string }[];
    records: Paginated<MasterRow>;
    filters: { search?: string; per_page?: number };
};

type DialogProps = {
    type: string;
    label: string;
    /** Absent when adding. */
    record?: MasterRow;
    onClose: () => void;
};

const MasterDialog = ({ type, label, record, onClose }: DialogProps) => {
    const { data, setData, post, put, processing, errors } = useForm({
        name: record?.name ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (record) {
            put(`/catalog/master/${type}/${record.id}`, options);
        } else {
            post(`/catalog/master/${type}`, options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {record ? 'Ubah' : 'Tambah'} {label}
                    </DialogTitle>
                    <DialogDescription>
                        Perubahan nama berlaku untuk semua koleksi yang
                        memakainya.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    <InputField
                        label="Nama"
                        name="name"
                        value={data.name}
                        onChange={(value) => setData('name', value)}
                        error={errors.name}
                        placeholder={`Nama ${label.toLowerCase()}`}
                        maxLength={150}
                        required
                        autoFocus
                    />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && (
                                <Loader2 className="h-4 w-4 animate-spin" />
                            )}
                            Simpan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
};

const CatalogMaster = ({ type, types, records, filters }: Props) => {
    const [editing, setEditing] = useState<MasterRow | 'new' | null>(null);
    const label = types.find((tab) => tab.key === type)?.label ?? '';

    useErrorToast('master');

    const columns = useMemo<ColumnDef<MasterRow, unknown>[]>(
        () => [
            { accessorKey: 'name', header: 'Nama' },
            { accessorKey: 'usage_count', header: 'Dipakai' },
            {
                id: 'actions',
                header: 'Aksi',
                cell: ({ row }) => (
                    <div className="flex gap-2">
                        <TableActionButton
                            color="green"
                            tooltip={`Ubah ${row.original.name}`}
                            icon={<Pencil className="h-3.5 w-3.5" />}
                            onClick={() => setEditing(row.original)}
                        />
                        <RowActions
                            label={row.original.name}
                            deleteHref={`/catalog/master/${type}/${row.original.id}`}
                            deleteDescription={`"${row.original.name}" akan dihapus permanen.`}
                            // An entry in use is refused, so do not offer it.
                            canDelete={row.original.usage_count === 0}
                        />
                    </div>
                ),
            },
        ],
        [type],
    );

    return (
        <AuthenticatedLayout
            head="Data Master"
            breadcrumbs={[
                { title: 'Katalog', href: '/catalog' },
                { title: 'Data Master' },
            ]}
            headerAction={
                <Button variant="outline" onClick={() => setEditing('new')}>
                    <Plus className="mr-2 h-4 w-4" />
                    Tambah {label}
                </Button>
            }
        >
            <TabStrip
                active={type}
                tabs={types.map((tab) => ({
                    ...tab,
                    href:
                        tab.key === type
                            ? undefined
                            : `/catalog/master/${tab.key}`,
                }))}
            />

            {/* Keyed so the search box does not carry over between lists. */}
            <DataTable
                key={type}
                columns={columns}
                data={records}
                url={`/catalog/master/${type}`}
                filters={filters}
                emptyTitle={`Belum ada ${label.toLowerCase()}`}
                emptyDescription="Tambahkan data, atau ubah pencarian"
            />

            {editing !== null && (
                <MasterDialog
                    type={type}
                    label={label}
                    record={editing === 'new' ? undefined : editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </AuthenticatedLayout>
    );
};

export default CatalogMaster;
