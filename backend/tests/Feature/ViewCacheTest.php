<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\View\FileViewFinder;
use Tests\TestCase;

class ViewCacheTest extends TestCase
{
    public function test_it_finds_every_view_path_that_view_cache_reads(): void
    {
        $finder = $this->app['view']->getFinder();

        $this->assertInstanceOf(FileViewFinder::class, $finder);

        $missing = collect($finder->getPaths())
            ->merge(collect($finder->getHints())->flatten())
            ->unique()
            ->reject(fn (string $path): bool => is_dir($path))
            ->values()
            ->all();

        $this->assertSame([], $missing);
    }
}
