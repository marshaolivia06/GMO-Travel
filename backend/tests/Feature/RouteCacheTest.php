<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Tests\TestCase;

class RouteCacheTest extends TestCase
{
    public function test_it_compiles_every_route_the_way_route_cache_does(): void
    {
        $routes = $this->app['router']->getRoutes();

        $this->assertInstanceOf(RouteCollection::class, $routes);

        foreach ($routes as $route) {
            $route->prepareForSerialization();
        }

        $this->assertNotEmpty($routes->compile()['attributes']);
    }

    public function test_it_gives_every_route_a_unique_name(): void
    {
        $names = collect($this->app['router']->getRoutes()->getRoutes())
            ->map(fn (Route $route): ?string => $route->getName())
            ->filter();

        $this->assertSame([], $names->duplicates()->values()->all());
    }
}
