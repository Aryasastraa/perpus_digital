<?php

declare(strict_types=1);

namespace App\Modules\Guide\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class GuideController extends Controller
{
    /**
     * ⚠️ Renders no data. Which features are listed comes from the sidebar the
     * user already has, so the page cannot describe a screen they cannot open.
     */
    public function index(): Response
    {
        return Inertia::render('guide/index');
    }

    /**
     * Marks the welcome tour as seen, so it is not offered again on sign-in.
     *
     * ⚠️ Only ever set once. Replaying the tour from the header must not move
     * the date, which records when the user was first shown around.
     */
    public function seen(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && $user->guide_seen_at === null) {
            $user->forceFill(['guide_seen_at' => now()])->save();
        }

        return back();
    }
}
