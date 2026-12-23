<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Book
 */
final class BookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'isbn' => $this->isbn,
            'edition' => $this->edition,
            'publish_year' => $this->publish_year,
            'publish_place' => $this->publish_place,
            'language' => $this->language,
            'classification' => $this->classification,
            'call_number' => $this->call_number,
            'collation' => $this->collation,
            'description' => $this->description,
            'is_public' => $this->is_public,
            'material_type_id' => $this->material_type_id,
            'material_type' => $this->whenLoaded('materialType', fn () => $this->materialType?->name),
            'publisher' => $this->whenLoaded('publisher', fn () => $this->publisher?->name),
            'authors' => $this->whenLoaded('authors', fn () => $this->authors->pluck('name')),
            'subjects' => $this->whenLoaded('subjects', fn () => $this->subjects->pluck('name')),
            'items_count' => $this->whenCounted('items'),
            'available_items_count' => $this->whenCounted('available_items'),
        ];
    }
}
