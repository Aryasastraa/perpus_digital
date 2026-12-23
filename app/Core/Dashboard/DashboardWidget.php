<?php

declare(strict_types=1);

namespace App\Core\Dashboard;

use App\Models\User;

/**
 * One panel on the dashboard: a single number, list, or chart.
 *
 * ⚠️ **A widget is chosen by permission, never by role.** A dashboard that
 * branched on role names would fall over for any role created later through
 * the role builder, and `NoRoleChecksTest` forbids it. Asking permission
 * instead makes the difference fall out of what roles already are: a role
 * created tomorrow, through the UI, gets a working dashboard the moment
 * someone ticks the permission a widget requires. No code is written and no
 * `match` arm has to be remembered.
 *
 * (That test scans for the call syntax itself, so the offending expression is
 * described here rather than written out.)
 *
 * ⚠️ **Widgets live in the module that owns their numbers**, not in a central
 * `Dashboard` service: `app/Modules/User/Dashboard/UsersKpiWidget.php` belongs
 * to User, which already knows what an "active user" is. A central service
 * grows without bound because it is the one place that has to know everything
 * about every module. Discovery (see `WidgetRegistry`) is what keeps that file
 * from ever needing to exist.
 */
abstract class DashboardWidget
{
    /**
     * Stable machine key, unique across all modules. Used to key the widget in
     * the payload and as the React component's list key.
     *
     * Never rename once it ships — see `WidgetRegistry` on why duplicates and
     * renames are caught loudly rather than silently.
     */
    abstract public function key(): string;

    /**
     * Human-readable heading drawn on the panel.
     */
    abstract public function title(): string;

    /**
     * The single permission a user must hold to see this widget.
     *
     * ⚠️ One permission, not a list. A widget answering a question that spans
     * two modules would need two permissions and then a rule about whether
     * "any" or "all" wins — and every such rule is a place for a widget to leak
     * a number its viewer may not see. Split it into two widgets instead: each
     * one then states plainly what it requires.
     */
    abstract public function permission(): string;

    /**
     * Compute this widget's payload for one user, under the active filters.
     *
     * ⚠️ Receives the user because scoping is the widget's own job: if some
     * users may only see part of the data, the module that owns it already
     * knows how to narrow it. Returning unscoped totals here would leak that
     * data through a screen nobody thinks of as a listing.
     *
     * ⚠️ **Scope to what the user may see first, then apply the filters.** The
     * filters narrow what is already permitted; they must never be the thing
     * that decides it, or anyone could widen their view by editing the URL.
     *
     * ⚠️ Eager-load anything you traverse. The dashboard renders many widgets
     * at once, so an N+1 here is multiplied by every panel on the page.
     * `EagerLoadingTest` only finds `*.index` routes, so it does **not** cover
     * this — `DashboardEagerLoadingTest` does, by hand.
     *
     * @return array<string, mixed>
     */
    abstract public function build(User $user, DashboardFilters $filters): array;

    /**
     * Which filter controls this widget actually honours, e.g.
     * `['period']`.
     *
     * ⚠️ **Declared, not assumed**, and the filter bar is the union of what the
     * visible widgets declare. A control that changes nothing teaches people to
     * distrust the ones that do.
     *
     * A widget that ignores the filter bar entirely returns `[]`, which is a
     * real answer: "expiring credentials in the next 30 days" is a question
     * about the future, so a period picker over past applications means nothing
     * to it.
     *
     * @return list<string>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Which React component draws this widget, resolved under
     * `modules/dashboard/widgets/`.
     *
     * Named rather than imported for the same reason as `Module::icon()`: the
     * choice is made here in PHP, while the component that honours it lives in
     * TypeScript. Unknown names fall back to a neutral panel, so a widget with
     * a typo still appears and still shows its number.
     */
    public function component(): string
    {
        return 'stat';
    }

    /**
     * Heading this widget sorts under, matching `Module::group()`
     * ('General', 'System', …) so the dashboard reads in the same
     * order as the sidebar.
     */
    public function group(): string
    {
        return 'General';
    }

    /**
     * Display order within the group. Lower sorts first.
     */
    public function order(): int
    {
        return 100;
    }

    /**
     * Width on the dashboard grid: `sm`, `md`, `lg`, or `full`.
     */
    public function size(): string
    {
        return 'sm';
    }

    /**
     * Lucide icon name, e.g. `Users`. Same contract as `Module::icon()`.
     */
    public function icon(): string
    {
        return 'ChartNoAxesColumn';
    }

    /**
     * Whether this widget is currently enabled. A disabled widget is not built
     * and not sent, but keeps its class so it can be switched back on.
     */
    public function enabled(): bool
    {
        return true;
    }
}
