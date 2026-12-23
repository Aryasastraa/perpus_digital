<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\BookItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BookItem
 */
final class BookItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_code' => $this->item_code,
            'inventory_code' => $this->inventory_code,
            'collection_type_id' => $this->collection_type_id,
            'collection_type' => $this->whenLoaded('collectionType', fn () => $this->collectionType?->name),
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn () => $this->location?->name),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'acquired_at' => $this->acquired_at?->toDateString(),
            'price' => $this->price,
        ];
    }
}
