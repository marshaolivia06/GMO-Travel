<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function statefulOrigin(): string
    {
        return (string) (config('cors.allowed_origins')[0] ?? 'http://localhost:5173');
    }
}
