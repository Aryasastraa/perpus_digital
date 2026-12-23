import { Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/core/components/confirm-dialog';
import { InfoItem } from '@/core/components/info-item';
import { SectionCard } from '@/core/components/section-card';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { Button } from '@/core/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/core/components/ui/table';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { ItemDialog } from '../components/item-dialog';
import type { BookItemRow, BookRow, Option, StatusOption } from '../types';

type Props = {
    book: BookRow;
    items: BookItemRow[];
    collectionTypes: Option[];
    locations: Option[];
    statuses: StatusOption[];
};

const CatalogShow = ({
    book,
    items,
    collectionTypes,
    locations,
    statuses,
}: Props) => {
    const canUpdate = useCan('catalog.update');

    // `null` is closed, `'new'` is the add form, a row is the edit form.
    const [editing, setEditing] = useState<BookItemRow | 'new' | null>(null);
    const [deleting, setDeleting] = useState<BookItemRow | null>(null);

    const details: [string, string | number | null | undefined][] = [
        ['Penulis', book.authors?.join(', ')],
        ['Penerbit', book.publisher],
        ['Tempat terbit', book.publish_place],
        ['Tahun terbit', book.publish_year],
        ['ISBN', book.isbn],
        ['Edisi', book.edition],
        ['Jenis bahan', book.material_type],
        ['Klasifikasi', book.classification],
        ['Nomor panggil', book.call_number],
        ['Deskripsi fisik', book.collation],
        ['Subjek', book.subjects?.join(', ')],
        ['Katalog publik', book.is_public ? 'Ditampilkan' : 'Disembunyikan'],
    ];

    return (
        <AuthenticatedLayout
            head={book.title}
            breadcrumbs={[
                { title: 'Katalog', href: '/catalog' },
                { title: book.title },
            ]}
            headerAction={
                canUpdate && (
                    <Button variant="outline" asChild>
                        <Link href={`/catalog/${book.id}/edit`}>
                            <Pencil className="mr-2 h-4 w-4" />
                            Ubah Judul
                        </Link>
                    </Button>
                )
            }
        >
            <div className="space-y-4">
                <SectionCard title="Informasi judul">
                    <h1 className="mb-4 text-lg font-semibold">{book.title}</h1>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {details.map(([label, value]) => (
                            <InfoItem
                                key={label}
                                label={label}
                                value={value || '—'}
                            />
                        ))}
                    </div>
                    {book.description && (
                        <p className="mt-4 text-sm whitespace-pre-line text-slate-600">
                            {book.description}
                        </p>
                    )}
                </SectionCard>

                <SectionCard
                    title={`Eksemplar (${items.length})`}
                    isEmpty={items.length === 0}
                    emptyText="Belum ada eksemplar. Judul tanpa eksemplar tidak bisa dipinjam."
                    action={
                        canUpdate && (
                            <Button size="sm" onClick={() => setEditing('new')}>
                                <Plus className="mr-1 h-4 w-4" />
                                Tambah Eksemplar
                            </Button>
                        )
                    }
                >
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kode</TableHead>
                                <TableHead>Lokasi</TableHead>
                                <TableHead>Tipe koleksi</TableHead>
                                <TableHead>Status</TableHead>
                                {canUpdate && <TableHead>Aksi</TableHead>}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {items.map((item) => (
                                <TableRow key={item.id}>
                                    <TableCell className="font-medium">
                                        {item.item_code}
                                    </TableCell>
                                    <TableCell>
                                        {item.location ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {item.collection_type ?? '—'}
                                    </TableCell>
                                    <TableCell>{item.status_label}</TableCell>
                                    {canUpdate && (
                                        <TableCell>
                                            <div className="flex gap-2">
                                                <TableActionButton
                                                    color="green"
                                                    tooltip={`Ubah ${item.item_code}`}
                                                    icon={
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    }
                                                    onClick={() =>
                                                        setEditing(item)
                                                    }
                                                />
                                                <TableActionButton
                                                    color="red"
                                                    tooltip={`Hapus ${item.item_code}`}
                                                    icon={
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    }
                                                    onClick={() =>
                                                        setDeleting(item)
                                                    }
                                                />
                                            </div>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </SectionCard>
            </div>

            {editing !== null && (
                <ItemDialog
                    bookId={book.id}
                    item={editing === 'new' ? undefined : editing}
                    collectionTypes={collectionTypes}
                    locations={locations}
                    statuses={statuses}
                    onClose={() => setEditing(null)}
                />
            )}

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                onConfirm={() =>
                    router.delete(`/catalog/${book.id}/items/${deleting?.id}`, {
                        preserveScroll: true,
                    })
                }
                title="Hapus eksemplar?"
                description={`Eksemplar ${deleting?.item_code} akan dihapus permanen.`}
                confirmLabel="Hapus"
                cancelLabel="Batal"
                destructive
            />
        </AuthenticatedLayout>
    );
};

export default CatalogShow;
