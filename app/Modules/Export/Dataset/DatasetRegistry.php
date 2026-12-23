<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

use App\Models\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Holds every registered dataset. Same shape as `ModuleRegistry`, and for the
 * same reason: dropping a class into the directory is the whole registration.
 */
final class DatasetRegistry
{
    /** @var array<string, Dataset> */
    private array $datasets = [];

    public function register(Dataset $dataset): void
    {
        $key = $dataset->key();

        if (isset($this->datasets[$key])) {
            throw new InvalidArgumentException(
                "Dataset [{$key}] is already registered by ".$this->datasets[$key]::class,
            );
        }

        $this->datasets[$key] = $dataset;
    }

    /** @return Collection<string, Dataset> */
    public function all(): Collection
    {
        return collect($this->datasets);
    }

    /**
     * Datasets this user may export, in display order.
     *
     * @return Collection<string, Dataset>
     */
    public function for(User $user): Collection
    {
        return $this->all()
            ->filter(fn (Dataset $d): bool => $d->allowedTo($user))
            ->sortBy([
                fn (Dataset $d): string => $d->group(),
                fn (Dataset $d): string => $d->label(),
            ]);
    }

    /**
     * One dataset, but only if this user may export it.
     *
     * ⚠️ Null rather than an exception, so callers answer with 404 — "forbidden"
     * would confirm the dataset exists, which is the rule `CvController` set.
     */
    public function find(string $key, User $user): ?Dataset
    {
        $dataset = $this->datasets[$key] ?? null;

        return $dataset?->allowedTo($user) === true ? $dataset : null;
    }

    public function get(string $key): Dataset
    {
        return $this->datasets[$key]
            ?? throw new InvalidArgumentException("Dataset [{$key}] is not registered.");
    }
}
