<?php

declare(strict_types=1);

namespace App\Core\Inertia;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Locates a page component on disk from its Inertia name.
 *
 * Inertia's stock FileViewFinder joins a flat list of paths with the component
 * name, which cannot express our layout: the `pages` segment sits *inside* the
 * module directory (modules/user/pages/index), not at the root.
 *
 * The rules here must stay in step with the resolver in resources/js/app.tsx
 * and the preload block in resources/views/app.blade.php:
 *
 *   user/index    -> resources/js/modules/user/pages/index.tsx
 *   welcome       -> resources/js/core/pages/welcome.tsx
 */
final class ModulePageFinder
{
    /**
     * @param  list<string>  $extensions
     */
    public function __construct(
        private readonly Filesystem $files,
        private readonly array $extensions,
    ) {}

    /**
     * Absolute path to the file backing a page component.
     *
     * @throws InvalidArgumentException When no matching file exists. Inertia
     *                                  relies on this exception type both when
     *                                  rendering and in assertInertia().
     */
    public function find(string $name): string
    {
        foreach ($this->candidates($name) as $candidate) {
            if ($this->files->exists($candidate)) {
                return $candidate;
            }
        }

        throw new InvalidArgumentException("Inertia page [{$name}] not found.");
    }

    /**
     * Every path the page could live at, in the order they are tried.
     *
     * @return list<string>
     */
    private function candidates(string $name): array
    {
        $base = str_contains($name, '/')
            ? 'js/modules/'.Str::before($name, '/').'/pages/'.Str::after($name, '/')
            : 'js/core/pages/'.$name;

        return array_map(
            fn (string $extension): string => resource_path("{$base}.{$extension}"),
            $this->extensions,
        );
    }
}
