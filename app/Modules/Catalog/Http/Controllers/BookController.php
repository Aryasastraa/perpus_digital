<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Database\SortRequest;
use App\Core\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\BookRequest;
use App\Modules\Catalog\Http\Resources\BookItemResource;
use App\Modules\Catalog\Http\Resources\BookResource;
use App\Modules\Catalog\ItemStatus;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\CollectionType;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Models\MaterialType;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\Catalog\Models\Subject;
use App\Modules\Catalog\Services\BookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class BookController extends Controller
{
    public function __construct(
        private readonly BookService $books,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sort = SortRequest::fromRequest($request);

        $books = $this->books->paginate([
            'search' => $request->string('search')->toString() ?: null,
            'material_type' => $request->integer('material_type') ?: null,
        ], $perPage, $sort);

        return Inertia::render('catalog/index', [
            'books' => BookResource::collection($books),
            'filters' => [
                ...$request->only('search', 'material_type'),
                'per_page' => $perPage,
                ...$sort->toFilters(BookService::SORTABLE),
            ],
            'materialTypes' => MaterialType::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('catalog/create', $this->formOptions());
    }

    public function store(BookRequest $request): RedirectResponse
    {
        $book = $this->books->create($request->validated(), $request->user());

        // To the title's own page: the next thing to do is add its copies.
        return to_route('catalog.show', $book)->with('status', 'Judul ditambahkan.');
    }

    public function show(Book $book): Response
    {
        $book->load(['authors', 'subjects', 'publisher', 'materialType']);

        return Inertia::render('catalog/show', [
            'book' => BookResource::make($book)->resolve(),
            'items' => BookItemResource::collection(
                $book->items()->with(['collectionType', 'location'])->orderBy('item_code')->get(),
            )->resolve(),
            'collectionTypes' => CollectionType::query()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => ItemStatus::options(),
        ]);
    }

    public function edit(Book $book): Response
    {
        $book->load(['authors', 'subjects', 'publisher']);

        return Inertia::render('catalog/edit', [
            'book' => BookResource::make($book)->resolve(),
            ...$this->formOptions(),
        ]);
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $this->books->update($book, $request->validated(), $request->user());

        return to_route('catalog.show', $book)->with('status', 'Judul diperbarui.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->items()->exists()) {
            return back()->withErrors(['book' => 'Hapus dulu semua eksemplar judul ini.']);
        }

        $book->delete();

        return to_route('catalog.index')->with('status', 'Judul dihapus.');
    }

    /**
     * What the title form offers: the choices, and the names already in use so
     * the same author is not typed two ways.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'materialTypes' => MaterialType::query()->orderBy('name')->get(['id', 'name']),
            'suggestions' => [
                'authors' => Author::query()->orderBy('name')->pluck('name'),
                'subjects' => Subject::query()->orderBy('name')->pluck('name'),
                'publishers' => Publisher::query()->orderBy('name')->pluck('name'),
            ],
        ];
    }
}
