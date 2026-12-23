<?php

declare(strict_types=1);

use App\Modules\Export\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

/*
 * Export module — authenticated web routes.
 *
 * ⚠️ `export.run` grants the *screen*; which datasets appear on it is decided by
 * the permissions the user holds on the modules that own the data. Holding
 * `export.run` alone is a valid state — an empty dataset list, not an error.
 */
Route::prefix('export')->middleware('can:export.run')->name('export.')->group(function (): void {
    Route::get('/', [ExportController::class, 'index'])->name('index');

    Route::get('/{dataset}/fields', [ExportController::class, 'fields'])->name('fields');
    Route::get('/{dataset}/field/{field}/options', [ExportController::class, 'options'])->name('options');

    /*
     * ⚠️ POST, though nothing changes. A condition list does not fit a query
     * string, and more importantly a GET would write filter values — names,
     * email addresses — into access logs and browser history.
     */
    Route::post('/{dataset}/preview', [ExportController::class, 'preview'])->name('preview');
    Route::post('/{dataset}/download', [ExportController::class, 'download'])->name('download');
});
