<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used for both create and edit: the form always sends every field.
 */
final class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rows the cataloguer added and left empty are not authors.
     */
    protected function prepareForValidation(): void
    {
        foreach (['authors', 'subjects'] as $key) {
            $this->merge([
                $key => array_values(array_unique(array_filter(
                    array_map(
                        fn (mixed $name): string => trim((string) $name),
                        (array) $this->input($key, []),
                    ),
                    fn (string $name): bool => $name !== '',
                ))),
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:500'],
            'authors' => ['array', 'max:50'],
            'authors.*' => ['string', 'max:150'],
            'subjects' => ['array', 'max:50'],
            'subjects.*' => ['string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'material_type_id' => ['nullable', 'integer', Rule::exists('material_types', 'id')],
            'isbn' => ['nullable', 'string', 'max:32'],
            'edition' => ['nullable', 'string', 'max:50'],
            'publish_year' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'publish_place' => ['nullable', 'string', 'max:100'],
            'language' => ['required', 'string', 'max:5'],
            'classification' => ['nullable', 'string', 'max:40'],
            'call_number' => ['nullable', 'string', 'max:50'],
            'collation' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_public' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'publish_year' => 'tahun terbit',
            'language' => 'bahasa',
        ];
    }
}
