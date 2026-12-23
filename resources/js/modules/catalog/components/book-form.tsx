import { Link, useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { CheckboxField } from '@/core/components/form/checkbox-field';
import { InputField } from '@/core/components/form/input-field';
import { SelectField } from '@/core/components/form/select-field';
import { TextareaField } from '@/core/components/form/textarea-field';
import { SectionCard } from '@/core/components/section-card';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import type { BookRow, Option, Suggestions } from '../types';
import { NameListField } from './name-list-field';

type Props = {
    materialTypes: Option[];
    suggestions: Suggestions;
    book?: BookRow;
};

/** A select cannot hold an empty value, so "not chosen" needs a stand-in. */
const NONE = 'none';

const LANGUAGES = [
    { value: 'id', label: 'Indonesia' },
    { value: 'en', label: 'Inggris' },
    { value: 'ar', label: 'Arab' },
    { value: 'other', label: 'Lainnya' },
];

export const BookForm = ({ materialTypes, suggestions, book }: Props) => {
    const editing = book !== undefined;
    const { data, setData, post, put, processing, errors } = useForm({
        title: book?.title ?? '',
        authors: book?.authors ?? [],
        subjects: book?.subjects ?? [],
        publisher: book?.publisher ?? '',
        material_type_id: book?.material_type_id?.toString() ?? '',
        isbn: book?.isbn ?? '',
        edition: book?.edition ?? '',
        publish_year: book?.publish_year?.toString() ?? '',
        publish_place: book?.publish_place ?? '',
        language: book?.language ?? 'id',
        classification: book?.classification ?? '',
        call_number: book?.call_number ?? '',
        collation: book?.collation ?? '',
        description: book?.description ?? '',
        is_public: book?.is_public ?? true,
    });

    // The server names a bad list entry `authors.2`; show it under the list.
    const listError = (key: 'authors' | 'subjects') =>
        Object.entries(errors).find(
            ([field]) => field === key || field.startsWith(`${key}.`),
        )?.[1];

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editing) {
            put(`/catalog/${book.id}`);
        } else {
            post('/catalog');
        }
    };

    const title = editing ? `Ubah ${book.title}` : 'Tambah Judul';
    const back = editing ? `/catalog/${book.id}` : '/catalog';

    return (
        <AuthenticatedLayout
            head={title}
            breadcrumbs={[
                { title: 'Katalog', href: '/catalog' },
                ...(editing
                    ? [{ title: book.title, href: back }, { title: 'Ubah' }]
                    : [{ title: 'Tambah Judul' }]),
            ]}
        >
            <form
                onSubmit={submit}
                className="grid items-start gap-4 lg:grid-cols-2"
            >
                <SectionCard title="Judul dan pengarang">
                    <div className="space-y-4">
                        <InputField
                            label="Judul"
                            name="title"
                            value={data.title}
                            onChange={(value) => setData('title', value)}
                            error={errors.title}
                            placeholder="Judul lengkap"
                            required
                        />
                        <NameListField
                            label="Penulis"
                            name="authors"
                            values={data.authors}
                            suggestions={suggestions.authors}
                            onChange={(value) => setData('authors', value)}
                            error={listError('authors')}
                        />
                        <NameListField
                            label="Subjek"
                            name="subjects"
                            values={data.subjects}
                            suggestions={suggestions.subjects}
                            onChange={(value) => setData('subjects', value)}
                            error={listError('subjects')}
                        />
                        <TextareaField
                            label="Deskripsi / abstrak"
                            name="description"
                            value={data.description}
                            onChange={(value) => setData('description', value)}
                            error={errors.description}
                            rows={5}
                        />
                    </div>
                </SectionCard>

                <SectionCard title="Penerbitan dan klasifikasi">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div
                            className="sm:col-span-2"
                            data-tour="field-publisher"
                        >
                            <Label htmlFor="publisher" className="mb-2 block">
                                Penerbit
                            </Label>
                            <Input
                                id="publisher"
                                list="publisher-suggestions"
                                value={data.publisher}
                                onChange={(e) =>
                                    setData('publisher', e.target.value)
                                }
                                placeholder="Nama penerbit"
                                maxLength={150}
                            />
                            <datalist id="publisher-suggestions">
                                {suggestions.publishers.map((name) => (
                                    <option key={name} value={name} />
                                ))}
                            </datalist>
                            {errors.publisher && (
                                <p className="mt-1 text-sm text-red-500">
                                    {errors.publisher}
                                </p>
                            )}
                        </div>
                        <InputField
                            label="Tempat terbit"
                            name="publish_place"
                            value={data.publish_place}
                            onChange={(value) =>
                                setData('publish_place', value)
                            }
                            error={errors.publish_place}
                            placeholder="Kota"
                        />
                        <InputField
                            label="Tahun terbit"
                            name="publish_year"
                            value={data.publish_year}
                            onChange={(value) => setData('publish_year', value)}
                            error={errors.publish_year}
                            inputMode="numeric"
                            maxLength={4}
                            placeholder="2026"
                        />
                        <InputField
                            label="ISBN"
                            name="isbn"
                            value={data.isbn}
                            onChange={(value) => setData('isbn', value)}
                            error={errors.isbn}
                            placeholder="978-..."
                        />
                        <InputField
                            label="Edisi"
                            name="edition"
                            value={data.edition}
                            onChange={(value) => setData('edition', value)}
                            error={errors.edition}
                            placeholder="Cetakan ke-2"
                        />
                        <SelectField
                            label="Jenis bahan"
                            name="material_type_id"
                            value={data.material_type_id}
                            onChange={(value) =>
                                setData(
                                    'material_type_id',
                                    value === NONE ? '' : value,
                                )
                            }
                            options={[
                                { value: NONE, label: 'Tidak ditentukan' },
                                ...materialTypes.map((type) => ({
                                    value: type.id.toString(),
                                    label: type.name,
                                })),
                            ]}
                            placeholder="Pilih jenis bahan"
                            error={errors.material_type_id}
                        />
                        <SelectField
                            label="Bahasa"
                            name="language"
                            value={data.language}
                            onChange={(value) => setData('language', value)}
                            options={LANGUAGES}
                            error={errors.language}
                        />
                        <InputField
                            label="Klasifikasi (DDC)"
                            name="classification"
                            value={data.classification}
                            onChange={(value) =>
                                setData('classification', value)
                            }
                            error={errors.classification}
                            placeholder="005.133"
                        />
                        <InputField
                            label="Nomor panggil"
                            name="call_number"
                            value={data.call_number}
                            onChange={(value) => setData('call_number', value)}
                            error={errors.call_number}
                            placeholder="005.133 ARI p"
                        />
                        <InputField
                            label="Deskripsi fisik"
                            name="collation"
                            value={data.collation}
                            onChange={(value) => setData('collation', value)}
                            error={errors.collation}
                            placeholder="xii, 250 hlm; 23 cm"
                            className="sm:col-span-2"
                        />
                        <CheckboxField
                            label="Tampilkan di katalog publik"
                            name="is_public"
                            checked={data.is_public}
                            onChange={(value) => setData('is_public', value)}
                            className="sm:col-span-2"
                        />
                    </div>
                </SectionCard>

                <div className="flex items-center gap-3 lg:col-span-2">
                    <Button
                        type="submit"
                        disabled={processing}
                        className="border-0 bg-brand-accent font-semibold text-white hover:bg-brand-accent/90"
                    >
                        {processing && (
                            <Loader2 className="h-4 w-4 animate-spin" />
                        )}
                        {editing ? 'Simpan' : 'Tambah Judul'}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={back}>Batal</Link>
                    </Button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
};
