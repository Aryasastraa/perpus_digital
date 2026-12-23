<?php

declare(strict_types=1);

use App\Modules\Guide\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

/*
 * No `can:` middleware, on purpose — see the Module for why the guide is open
 * to everyone signed in. Named `guide`, not `guide.index`, so EagerLoadingTest
 * does not take it for a listing.
 */

Route::get('/guide', [GuideController::class, 'index'])->name('guide');

Route::post('/guide/seen', [GuideController::class, 'seen'])->name('guide.seen');
