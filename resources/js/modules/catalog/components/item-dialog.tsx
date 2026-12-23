import { useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { DateField } from '@/core/components/form/date-field';
import { InputField } from '@/core/components/form/input-field';
import { SelectField } from '@/core/components/form/select-field';
import { Button } from '@/core/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/core/components/ui/dialog';
import type { BookItemRow, Option, StatusOption } from '../types';

type Props = {
    bookId: number;
    /** Absent when adding a new copy. */
    item?: BookItemRow;
    collectionTypes: Option[];
    locations: Option[];
    statuses: StatusOption[];
    onClose: () => void;
};

const NONE = 'none';

const choices = (options: Option[]) => [
    { value: NONE, label: 'Tidak ditentukan' },
    ...options.map((option) => ({
        value: option.id.toString(),
        label: option.name,
    })),
];

/**
 * Add or edit one copy. Mounted only while open, so each opening starts from
 * the copy it was given.
 */
export const ItemDialog = ({
    bookId,
    item,
    collectionTypes,
    locations,
    statuses,
    onClose,
}: Props) => {
    const { data, setData, post, put, processing, errors } = useForm({
        item_code: item?.item_code ?? '',
        inventory_code: item?.inventory_code ?? '',
        collection_type_id: item?.collection_type_id?.toString() ?? '',
        location_id: item?.location_id?.toString() ?? '',
        status: item?.status ?? 'available',
        acquired_at: item?.acquired_at ?? '',
        price: item?.price?.toString() ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (item) {
            put(`/catalog/${bookId}/items/${item.id}`, options);
        } else {
            post(`/catalog/${bookId}/items`, options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {item ? 'Ubah Eksemplar' : 'Tambah Eksemplar'}
                    </DialogTitle>
                    <DialogDescription>
                        Satu eksemplar adalah satu buku fisik yang bisa
                        dipinjam.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    <InputField
                        label="Kode eksemplar (barcode)"
                        name="item_code"
                        value={data.item_code}
                        onChange={(value) => setData('item_code', value)}
                        error={errors.item_code}
                        placeholder="B00001"
                        maxLength={50}
                        required
                        autoFocus
                    />
                    <InputField
                        label="Nomor inventaris"
                        name="inventory_code"
                        value={data.inventory_code}
                        onChange={(value) => setData('inventory_code', value)}
                        error={errors.inventory_code}
                        placeholder="Opsional"
                    />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <SelectField
                            label="Tipe koleksi"
                            name="collection_type_id"
                            value={data.collection_type_id}
                            onChange={(value) =>
                                setData(
                                    'collection_type_id',
                                    value === NONE ? '' : value,
                                )
                            }
                            options={choices(collectionTypes)}
                            placeholder="Pilih tipe"
                            error={errors.collection_type_id}
                        />
                        <SelectField
                            label="Lokasi"
                            name="location_id"
                            value={data.location_id}
                            onChange={(value) =>
                                setData(
                                    'location_id',
                                    value === NONE ? '' : value,
                                )
                            }
                            options={choices(locations)}
                            placeholder="Pilih lokasi"
                            error={errors.location_id}
                        />
                        <SelectField
                            label="Status"
                            name="status"
                            value={data.status}
                            onChange={(value) => setData('status', value)}
                            options={statuses}
                            error={errors.status}
                        />
                        <DateField
                            label="Tanggal perolehan"
                            name="acquired_at"
                            value={data.acquired_at}
                            onChange={(value) => setData('acquired_at', value)}
                            error={errors.acquired_at}
                            placeholder="Pilih tanggal"
                        />
                    </div>
                    <InputField
                        label="Harga (Rp)"
                        name="price"
                        value={data.price}
                        onChange={(value) => setData('price', value)}
                        error={errors.price}
                        inputMode="numeric"
                        placeholder="Opsional"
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
