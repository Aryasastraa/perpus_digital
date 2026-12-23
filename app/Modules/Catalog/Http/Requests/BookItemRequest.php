<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\ItemStatus;
use App\Modules\Catalog\Models\BookItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BookItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var BookItem|null $item */
        $item = $this->route('item');

        return [
            'item_code' => [
                'required', 'string', 'max:50',
                Rule::unique('book_items', 'item_code')->ignore($item?->id),
            ],
            'inventory_code' => ['nullable', 'string', 'max:100'],
            'collection_type_id' => ['nullable', 'integer', Rule::exists('collection_types', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'status' => ['required', Rule::enum(ItemStatus::class)],
            'acquired_at' => ['nullable', 'date'],
            'price' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'item_code' => 'kode eksemplar',
            'acquired_at' => 'tanggal perolehan',
            'price' => 'harga',
        ];
    }
}
