<?php

declare(strict_types=1);

use App\Modules\Dashboard\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
 * Dashboard module — authenticated web routes.
 *
 * ⚠️ **No `can:` middleware, on purpose.** A user holding no permissions at all
 * must still land somewhere after signing in; gating this route would send them
 * to a 403 on their first screen. Whether they may *open* the page is not worth
 * asking, because the page shows nothing on its own: every panel is gated by
 * its own widget's permission, so an unprivileged user gets an empty dashboard
 * rather than a forbidden one. `AuthFlowTest` holds this.
 *
 * ⚠️ Named `dashboard`, deliberately **not** `dashboard.index`.
 *
 * 1. `LoginRequest::getRedirectUrl()` redirects to `route('dashboard')`.
 * 2. `*.index` is the naming convention for **listings**, and the query-count
 *    guard on listings measures whether queries grow with row count. A
 *    dashboard has no row count to grow — it is a fixed set of widgets — so it
 *    has its own guard, `DashboardEagerLoadingTest`, which counts queries as
 *    the number of **widgets** grows.
 */

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');
