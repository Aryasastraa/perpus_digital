<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shares the current user's effective permissions with the frontend, so the
 * UI can hide what the user cannot do. This is a convenience for rendering
 * only — every route still enforces its own `can:` middleware server-side.
 */
final class ShareModuleAccess
{
    public function __construct(
        private readonly ModuleRegistry $registry,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('access', function () use ($request): array {
            $user = $request->user();

            if ($user === null) {
                return ['permissions' => [], 'modules' => []];
            }

            $permissions = $user->getAllPermissions()
                ->pluck('name')
                ->values()
                ->all();

            // A module is "visible" when the user holds at least one of its
            // permissions — enough for the sidebar to decide what to show.
            $visible = $this->registry->enabled()
                ->filter(fn (Module $module): bool => array_intersect(
                    $module->permissions(),
                    $permissions,
                ) !== []);

            return [
                'permissions' => $permissions,
                'modules' => $visible->keys()->values()->all(),

                // ⚠️ The sidebar is built from **this**, not from a list kept in
                // the frontend: a promise kept in two places is quiet when the
                // second one is forgotten, and a module would silently be absent.
                'navigation' => $visible
                    ->filter(fn (Module $module): bool => $module->navigation() !== null)
                    ->sortBy(fn (Module $module): int => $module->order())
                    ->map(fn (Module $module): array => [
                        'key' => $module->key(),
                        'title' => $module->name(),
                        'url' => $module->navigation(),
                        'icon' => $module->icon(),
                        'group' => $module->group(),
                    ])
                    ->values()
                    ->all(),
            ];
        });

        return $next($request);
    }
}
