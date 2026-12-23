import { Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Plus, SlidersHorizontal } from 'lucide-react';
import { useMemo } from 'react';
import { DataTable } from '@/core/components/table/data-table';
import type { Paginated } from '@/core/components/table/data-table-pagination';
import { RowActions } from '@/core/components/table/row-actions';
import { Button } from '@/core/components/ui/button';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { useErrorToast } from '../hooks/use-error-toast';
import type { BookRow, Option } from '../types';

type Props = {
    books: Paginated<BookRow>;
    materialTypes: Option[];
    filters: { search?: string; material_type?: string; per_page?: number };
};

const CatalogIndex = ({ books, materialTypes, filters }: Props) => {
    const canCreate = useCan('catalog.create');
    const canUpdate = useCan('catalog.update');
    const canDelete = useCan('catalog.delete');
    const canMaster = useCan('catalog.master');

    useErrorToast('book');

    const columns = useMemo<ColumnDef<BookRow, unknown>[]>(
        () => [
            {
                accessorKey: 'title',
                header: 'Judul',
                enableSorting: true,
                cell: ({ row }) => (
                    <div>
                        <Link
                            href={`/catalog/${row.original.id}`}
                            className="font-medium hover:underline"
                        >
                            {row.original.title}
                        </Link>
                        <p className="text-xs text-slate-400">
                            {row.original.authors?.join(', ') || '—'}
                        </p>
                    </div>
                ),
            },
            {
                accessorKey: 'isbn',
                header: 'ISBN',
                cell: ({ row }) => row.original.isbn ?? '—',
            },
            {
                accessorKey: 'publish_year',
                header: 'Tahun',
                enableSorting: true,
                cell: ({ row }) => row.original.publish_year ?? '—',
            },
            {
                id: 'material_type',
                header: 'Jenis',
                cell: ({ row }) => row.original.material_type ?? '—',
            },
            {
                id: 'items',
                header: 'Tersedia / Eksemplar',
                cell: ({ row }) =>
                    `${row.original.available_items_count ?? 0} / ${row.original.items_count ?? 0}`,
            },
            {
                id: 'actions',
                header: 'Aksi',
                cell: ({ row }) => (
                    <RowActions
                        label={row.original.title}
                        editHref={`/catalog/${row.original.id}/edit`}
                        deleteHref={`/catalog/${row.original.id}`}
                        deleteDescription={`Judul "${row.original.title}" akan dihapus permanen.`}
                        canEdit={canUpdate}
                        // A title with copies is refused, so do not offer it.
                        canDelete={canDelete && !row.original.items_count}
                    />
                ),
            },
        ],
        [canUpdate, canDelete],
    );

    return (
        <AuthenticatedLayout
            head="Katalog"
            breadcrumbs={[{ title: 'Katalog' }]}
            headerAction={
                <div className="flex gap-2">
                    {canMaster && (
                        <Button variant="outline" asChild>
                            <Link href="/catalog/master/authors">
                                <SlidersHorizontal className="mr-2 h-4 w-4" />
                                Data Master
                            </Link>
                        </Button>
                    )}
                    {canCreate && (
                        <Button variant="outline" asChild>
                            <Link href="/catalog/create">
                                <Plus className="mr-2 h-4 w-4" />
                                Tambah Judul
                            </Link>
                        </Button>
                    )}
                </div>
            }
        >
            <DataTable
                columns={columns}
                data={books}
                url="/catalog"
                filters={filters}
                emptyTitle="Belum ada judul"
                emptyDescription="Tambahkan judul, atau ubah pencarian dan filter"
                tableFilters={[
                    {
                        key: 'material_type',
                        label: 'Jenis',
                        allLabel: 'Semua',
                        options: materialTypes.map((type) => ({
                            value: type.id.toString(),
                            label: type.name,
                        })),
                    },
                ]}
            />
        </AuthenticatedLayout>
    );
};

export default CatalogIndex;
