<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class RouteRateLimits
{
    /**
     * @param  array<string, int>  $attemptsPerMinute
     */
    public static function perMinute(array $attemptsPerMinute): void
    {
        foreach ($attemptsPerMinute as $name => $attempts) {
            RateLimiter::for($name, static fn (Request $request): Limit => Limit::perMinute($attempts)
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
        }
    }
}
