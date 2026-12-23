<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * ⚠️ Vite is switched off for the whole suite, and that is the point.
     *
     * Without this, any test that renders a page resolves its component
     * through `public/build/manifest.json` — a file that is **gitignored**.
     * So a fresh clone, or a branch where a page was added without running
     * `npm run build`, fails with:
     *
     *     Unable to locate file in Vite manifest: …/pages/index.tsx
     *
     * Nothing is actually broken in that case — the build is simply stale, and
     * the message points at the wrong thing. A suite that is red for a reason
     * unrelated to the code teaches people to ignore red.
     *
     * What is given up: these tests no longer prove a page's assets can be
     * built. `npm run build` and `tsc` check that directly, and
     * `PageResolutionTest` asserts every rendered component has a real `.tsx`
     * file behind it, which is the part a server-side test can meaningfully
     * guarantee.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
