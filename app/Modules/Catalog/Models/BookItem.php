<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One physical copy of a title.
 *
 * @property int $id
 * @property int $book_id
 * @property string $item_code
 * @property string|null $inventory_code
 * @property int|null $collection_type_id
 * @property int|null $location_id
 * @property ItemStatus $status
 * @property Carbon|null $acquired_at
 * @property int|null $price
 */
final class BookItem extends Model
{
    protected $fillable = [
        'item_code',
        'inventory_code',
        'collection_type_id',
        'location_id',
        'status',
        'acquired_at',
        'price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'acquired_at' => 'date',
            'price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<CollectionType, $this>
     */
    public function collectionType(): BelongsTo
    {
        return $this->belongsTo(CollectionType::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
