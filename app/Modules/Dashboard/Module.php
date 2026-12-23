<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Core\Module\Module as BaseModule;

/**
 * The landing screen after login: an assembly of widgets, not a screen of its own.
 *
 * ⚠️ **This module owns no numbers.** It knows how to arrange panels and
 * nothing else; every figure on the page is computed by a `DashboardWidget`
 * living in the module that owns that data (`User`, `Log`…). One central
 * service that has to know how every module counts things grows every time a
 * module does; keeping assembly and arithmetic apart stops that.
 *
 * ⚠️ **No per-role dashboards.** Widgets are selected by permission, never by
 * role name, so a role created tomorrow through the UI gets a working dashboard
 * with no code written. `NoRoleChecksTest` forbids `hasRole()` in the app.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'dashboard';
    }

    public function name(): string
    {
        return 'Dashboard';
    }

    public function description(): string
    {
        return 'Landing screen assembled from the widgets a user may see.';
    }

    public function group(): string
    {
        return 'General';
    }

    /**
     * First in the sidebar — it is where everyone lands.
     */
    public function order(): int
    {
        return 1;
    }

    /**
     * ⚠️ **Null, and that is not an oversight.** The sidebar pins Dashboard
     * itself, above the module list, as `DASHBOARD` in
     * `core/hooks/use-navigation.ts`: it is where everyone lands, including a
     * user holding no permissions at all, so it cannot be conditional on
     * holding one. Declaring a url here as well would render the entry twice.
     */
    public function navigation(): ?string
    {
        return null;
    }

    public function icon(): string
    {
        return 'LayoutDashboard';
    }

    /**
     * ⚠️ **`view` only, and it grants nothing on its own.** Holding
     * `dashboard.view` opens an empty page; every panel on it is gated by the
     * permission its own widget declares. So this is permission to *stand in
     * the room*, not to see anything in it.
     *
     * It exists rather than being skipped because the sidebar is built from
     * module permissions (`ShareModuleAccess`): a module holding none is
     * invisible to everyone, including `super-admin`.
     */
    public function abilities(): array
    {
        return [
            'view' => 'Open the dashboard — shows nothing until a widget below is ticked',
        ];
    }
}
