<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Core\Database\AppliesSorting;
use App\Core\Database\SortRequest;
use App\Models\User;
use App\Modules\Catalog\ItemStatus;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\Catalog\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class BookService
{
    use AppliesSorting;

    /**
     * @var array<string, string> Header key => orderable column.
     */
    public const SORTABLE = [
        'title' => 'title',
        'publish_year' => 'publish_year',
        'created_at' => 'created_at',
    ];

    /**
     * @param  array{search?: string|null, material_type?: int|null}  $filters
     * @return LengthAwarePaginator<int, Book>
     */
    public function paginate(
        array $filters = [],
        int $perPage = 20,
        ?SortRequest $sort = null,
    ): LengthAwarePaginator {
        $query = Book::query()
            ->with(['authors', 'materialType'])
            ->withCount([
                'items',
                'items as available_items_count' => fn (Builder $query) => $query
                    ->where('status', ItemStatus::Available->value),
            ])
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) => $query->where(
                    fn (Builder $query) => $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhereHas('authors', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('items', fn (Builder $query) => $query->where('item_code', $search)),
                ),
            )
            ->when(
                $filters['material_type'] ?? null,
                fn (Builder $query, int $id) => $query->where('material_type_id', $id),
            );

        return $this->applySort($query, $sort, self::SORTABLE, 'title')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data  Validated by BookRequest.
     */
    public function create(array $data, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($data, $actor): Book {
            $book = Book::query()->create([
                ...$this->attributes($data),
                'created_by' => $actor?->id,
            ]);

            $this->syncNames($book, $data);

            return $book;
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated by BookRequest.
     */
    public function update(Book $book, array $data, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($book, $data, $actor): Book {
            $book->update([
                ...$this->attributes($data),
                'updated_by' => $actor?->id,
            ]);

            $this->syncNames($book, $data);

            return $book;
        });
    }

    /**
     * The columns of the title itself. The publisher arrives as a name, and is
     * added to the list on the spot when it is new.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $publisher = $data['publisher'] ?? null;

        unset($data['publisher'], $data['authors'], $data['subjects']);

        return [
            ...$data,
            'publisher_id' => $publisher
                ? Publisher::query()->firstOrCreate(['name' => $publisher])->id
                : null,
        ];
    }

    /**
     * Authors and subjects are typed by name for the same reason as the
     * publisher: cataloguing a book must not mean leaving the form first.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncNames(Book $book, array $data): void
    {
        $authors = [];

        foreach (array_values($data['authors'] ?? []) as $position => $name) {
            $author = Author::query()->firstOrCreate(['name' => $name]);
            $authors[$author->id] ??= ['position' => $position];
        }

        $book->authors()->sync($authors);

        $book->subjects()->sync(array_map(
            fn (string $name): int => Subject::query()->firstOrCreate(['name' => $name])->id,
            array_values($data['subjects'] ?? []),
        ));
    }
}
