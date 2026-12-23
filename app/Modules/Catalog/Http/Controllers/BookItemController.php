<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\BookItemRequest;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\BookItem;
use Illuminate\Http\RedirectResponse;

/**
 * Copies of one title. The routes are scoped, so a copy can only be reached
 * through the title it belongs to.
 */
final class BookItemController extends Controller
{
    public function store(BookItemRequest $request, Book $book): RedirectResponse
    {
        $book->items()->create($request->validated());

        return back()->with('status', 'Eksemplar ditambahkan.');
    }

    public function update(BookItemRequest $request, Book $book, BookItem $item): RedirectResponse
    {
        $item->update($request->validated());

        return back()->with('status', 'Eksemplar diperbarui.');
    }

    public function destroy(Book $book, BookItem $item): RedirectResponse
    {
        $item->delete();

        return back()->with('status', 'Eksemplar dihapus.');
    }
}
