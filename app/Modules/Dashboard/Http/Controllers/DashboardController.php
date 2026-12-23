<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Core\Dashboard\DashboardFilters;
use App\Core\Dashboard\WidgetRegistry;
use App\Core\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ⚠️ No branches on role names: the registry asks `can()` per widget, so what
 * each person sees is a consequence of the permissions they hold rather than a
 * decision made here. A role that did not exist when this file was written
 * renders fine.
 */
final class DashboardController extends Controller
{
    public function __construct(
        private readonly WidgetRegistry $widgets,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $filters = DashboardFilters::fromRequest($request);

        return Inertia::render('dashboard/index', [
            // ⚠️ Widgets the user may not see are **absent**, never present
            // with a zero — a forbidden 0 and a real 0 are indistinguishable on
            // screen, so sending one would both lie and leak.
            'widgets' => $this->widgets->payloadFor($user, $filters),

            // Which controls to draw: the union of what the visible widgets
            // declare, so nobody gets a dropdown that changes nothing.
            'controls' => $this->widgets->filterControlsFor($user),

            'filters' => $filters->toArray(),
        ]);
    }
}
