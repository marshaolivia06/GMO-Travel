<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function statefulOrigin(): string
    {
        $domains = array_filter(array_map('trim', (array) config('sanctum.stateful', [])));

        return 'http://'.(string) (reset($domains) ?: 'localhost');
    }
}
