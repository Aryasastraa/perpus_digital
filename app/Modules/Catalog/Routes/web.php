<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\BookController;
use App\Modules\Catalog\Http\Controllers\BookItemController;
use App\Modules\Catalog\Http\Controllers\MasterController;
use Illuminate\Support\Facades\Route;

/*
 * Catalog module — authenticated web routes.
 *
 * `master/...` is declared before `{book}`, and `{book}` only matches numbers,
 * so neither can swallow the other.
 */

Route::prefix('catalog')->name('catalog.')->group(function (): void {
    Route::prefix('master/{type}')->name('master.')->middleware('can:catalog.master')->group(function (): void {
        Route::get('/', [MasterController::class, 'index'])->name('index');
        Route::post('/', [MasterController::class, 'store'])->name('store');
        Route::put('/{id}', [MasterController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [MasterController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::get('/', [BookController::class, 'index'])
        ->middleware('can:catalog.view')
        ->name('index');

    Route::get('/create', [BookController::class, 'create'])
        ->middleware('can:catalog.create')
        ->name('create');

    Route::post('/', [BookController::class, 'store'])
        ->middleware('can:catalog.create')
        ->name('store');

    Route::get('/{book}', [BookController::class, 'show'])
        ->whereNumber('book')
        ->middleware('can:catalog.view')
        ->name('show');

    Route::get('/{book}/edit', [BookController::class, 'edit'])
        ->whereNumber('book')
        ->middleware('can:catalog.update')
        ->name('edit');

    Route::put('/{book}', [BookController::class, 'update'])
        ->whereNumber('book')
        ->middleware('can:catalog.update')
        ->name('update');

    Route::delete('/{book}', [BookController::class, 'destroy'])
        ->whereNumber('book')
        ->middleware('can:catalog.delete')
        ->name('destroy');

    // Copies are part of editing a title, so they share its permission.
    Route::prefix('{book}/items')->name('items.')
        ->whereNumber('book')
        ->middleware('can:catalog.update')
        ->scopeBindings()
        ->group(function (): void {
            Route::post('/', [BookItemController::class, 'store'])->name('store');
            Route::put('/{item}', [BookItemController::class, 'update'])->name('update');
            Route::delete('/{item}', [BookItemController::class, 'destroy'])->name('destroy');
        });
});
