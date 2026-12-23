<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

/**
 * Shares the props every page needs, regardless of module.
 *
 * Module-specific props do not belong here — share those from the module's
 * own controllers. Cross-cutting authorization data is shared separately by
 * {@see ShareModuleAccess}.
 */
final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],

            // Services report what they did with ->with('status', ...).
            // Without this the message is written to the session and never
            // reaches the page.
            //
            // ⚠️ `id` is what makes a repeat show. The client keys its toast on
            // this prop, so two identical messages in a row — saving the same
            // form twice, say — are otherwise indistinguishable
            // from the first, and the second toast never fires.
            'flash' => [
                'status' => fn (): ?string => $request->session()->get('status'),
                'id' => fn (): ?string => $request->session()->get('status')
                    ? (string) Str::uuid()
                    : null,
            ],

        ];
    }
}
