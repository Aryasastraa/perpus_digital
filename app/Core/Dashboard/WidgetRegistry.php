<?php

declare(strict_types=1);

namespace App\Core\Dashboard;

use App\Models\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Holds every discovered dashboard widget and decides which ones a user sees.
 *
 * Registered as a singleton so discovery runs once per request, mirroring
 * `ModuleRegistry`.
 */
final class WidgetRegistry
{
    /** @var array<string, DashboardWidget> */
    private array $widgets = [];

    /**
     * ⚠️ Duplicate keys throw rather than overwrite, the same as
     * `ModuleRegistry::register()`. Two widgets sharing a key would mean one
     * silently replaces the other: a panel disappears from the dashboard with
     * no error, and the module that lost it still looks correct in isolation.
     * That is the failure mode of anything matched **by name**: it loses to a
     * rename, quietly.
     */
    public function register(DashboardWidget $widget): void
    {
        $key = $widget->key();

        if (isset($this->widgets[$key])) {
            throw new InvalidArgumentException(
                "Dashboard widget [{$key}] is already registered by ".$this->widgets[$key]::class,
            );
        }

        $this->widgets[$key] = $widget;
    }

    public function has(string $key): bool
    {
        return isset($this->widgets[$key]);
    }

    /**
     * Every registered widget, including disabled ones.
     *
     * @return Collection<string, DashboardWidget>
     */
    public function all(): Collection
    {
        return collect($this->widgets);
    }

    /**
     * Only widgets that are currently enabled.
     *
     * @return Collection<string, DashboardWidget>
     */
    public function enabled(): Collection
    {
        return $this->all()->filter(
            fn (DashboardWidget $widget): bool => $widget->enabled(),
        );
    }

    /**
     * The widgets this user may see, in display order.
     *
     * ⚠️ **This is the only place the dashboard decides anything**, and it asks
     * `can()`, never `hasRole()`. Every difference between one person's dashboard
     * and another's falls out of the permissions their roles already hold —
     * which is what makes a role invented tomorrow, through the role builder,
     * get a working dashboard with no deploy.
     *
     * @return Collection<string, DashboardWidget>
     */
    public function visibleTo(User $user): Collection
    {
        return $this->enabled()
            ->filter(fn (DashboardWidget $widget): bool => $user->can($widget->permission()))
            // Comparators, not key extractors: `sortBy` with an array calls
            // each one with two items.
            ->sortBy([
                fn (DashboardWidget $a, DashboardWidget $b): int => $a->order() <=> $b->order(),
                fn (DashboardWidget $a, DashboardWidget $b): int => $a->title() <=> $b->title(),
            ]);
    }

    /**
     * Build the payload for every widget this user may see.
     *
     * ⚠️ A widget the user cannot see is **absent**, not zero. Sending it with
     * an empty value would draw a panel reading "0 users" to someone who
     * simply is not allowed to know — which is both a lie and a leak, since a
     * real 0 and a forbidden 0 would look identical. Same reasoning as
     * `whenLoaded` in API resources: missing means missing.
     *
     * @return list<array<string, mixed>>
     */
    public function payloadFor(User $user, ?DashboardFilters $filters = null): array
    {
        // All time, matching what `fromRequest` builds for a bare `/dashboard`.
        $filters ??= new DashboardFilters;

        // `array_values` is what makes this a list rather than merely an array —
        // `Collection::all()` keeps the string keys the registry is stored under,
        // the same reason `ModuleRegistry::permissions()` does it.
        return array_values(
            $this->visibleTo($user)
                ->map(fn (DashboardWidget $widget): array => [
                    'key' => $widget->key(),
                    'title' => $widget->title(),
                    'component' => $widget->component(),
                    'group' => $widget->group(),
                    'size' => $widget->size(),
                    'icon' => $widget->icon(),
                    'data' => $widget->build($user, $filters),
                ])
                ->all(),
        );
    }

    /**
     * Which filter controls to draw for this user: the union of what their
     * visible widgets declare, in a fixed display order.
     *
     * ⚠️ A union, not a fixed list: a control that changes nothing teaches
     * people to distrust the ones that do.
     *
     * ⚠️ Ordered here rather than by discovery order, which is filesystem order
     * and therefore arbitrary: the bar must not rearrange itself because a
     * module was renamed.
     *
     * @return list<string>
     */
    public function filterControlsFor(User $user): array
    {
        $declared = $this->visibleTo($user)
            ->flatMap(fn (DashboardWidget $widget): array => $widget->filters())
            ->unique()
            ->all();

        $order = $this->controlOrder();

        return array_values(array_filter(
            $order,
            fn (string $control): bool => in_array($control, $declared, strict: true),
        ));
    }

    /**
     * Every control the filter bar can draw, in display order. Add a name here
     * when `DashboardFilters` and the frontend `FilterBar` learn a new one.
     *
     * @return list<string>
     */
    private function controlOrder(): array
    {
        return ['period'];
    }
}
