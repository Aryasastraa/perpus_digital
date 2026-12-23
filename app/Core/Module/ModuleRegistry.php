<?php

declare(strict_types=1);

namespace App\Core\Module;

use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Holds every registered module and answers questions about them.
 *
 * Registered as a singleton so the module list is resolved once per request.
 */
final class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    public function register(Module $module): void
    {
        $key = $module->key();

        if (isset($this->modules[$key])) {
            throw new InvalidArgumentException(
                "Module [{$key}] is already registered by ".$this->modules[$key]::class,
            );
        }

        $this->modules[$key] = $module;
    }

    public function has(string $key): bool
    {
        return isset($this->modules[$key]);
    }

    public function get(string $key): Module
    {
        return $this->modules[$key]
            ?? throw new InvalidArgumentException("Module [{$key}] is not registered.");
    }

    /**
     * Every registered module, including disabled ones.
     *
     * @return Collection<string, Module>
     */
    public function all(): Collection
    {
        return collect($this->modules);
    }

    /**
     * Only modules that are currently enabled.
     *
     * @return Collection<string, Module>
     */
    public function enabled(): Collection
    {
        return $this->all()->filter(fn (Module $module): bool => $module->enabled());
    }

    /**
     * Modules sorted for display, grouped by their `group()`.
     *
     * @return Collection<string, Collection<int, Module>>
     */
    public function grouped(): Collection
    {
        return $this->all()
            ->sortBy([
                fn (Module $module): int => $module->order(),
                fn (Module $module): string => $module->name(),
            ])
            ->groupBy(fn (Module $module): string => $module->group());
    }

    /**
     * Every permission declared across all modules.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        // `array_values` is what makes this a list rather than merely an
        // array — `Collection::all()` keeps whatever keys flatMap produced.
        return array_values(
            $this->all()
                ->flatMap(fn (Module $module): array => $module->permissions())
                ->all(),
        );
    }

    /**
     * The module that owns a permission, or null if none declares it.
     */
    public function moduleFor(string $permission): ?Module
    {
        $key = str_contains($permission, '.')
            ? strstr($permission, '.', before_needle: true)
            : $permission;

        return $this->modules[$key] ?? null;
    }
}
