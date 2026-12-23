<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The way in to every settings screen: one card per screen.
 *
 * ⚠️ **A landing page rather than a tab strip.** A tab strip makes every screen
 * a peer of every other and has to be redrawn identically on each of them; a
 * card says what the screen is for before it is opened and lives in one place.
 *
 * `count` and `unit` are optional: set them when a screen manages a list of
 * things (e.g. `'count' => Thing::count(), 'unit' => 'things'`), leave `count`
 * null when it holds single values.
 */
final class SettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('settings/index', [
            'catalogues' => [
                [
                    'key' => 'general',
                    'label' => 'General',
                    'description' => 'What the system log records and how long it keeps it.',
                    'href' => '/settings/general',
                    'icon' => 'SlidersHorizontal',
                    'count' => null,
                    'unit' => '',
                ],
            ],
        ]);
    }
}
