<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginThrottle
{
    private const MAX_ATTEMPTS = 2;

    private const DECAY_SECONDS = 900;

    public function ensureIsNotRateLimited(Request $request, string $identifier): void
    {
        $key = $this->key($request, $identifier);

        if (! RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        Event::dispatch(new Lockout($request));

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'identifier' => [trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ])],
        ]);
    }

    public function hit(Request $request, string $identifier): void
    {
        RateLimiter::hit($this->key($request, $identifier), self::DECAY_SECONDS);
    }

    public function clear(Request $request, string $identifier): void
    {
        RateLimiter::clear($this->key($request, $identifier));
    }

    private function key(Request $request, string $identifier): string
    {
        return Str::transliterate(Str::lower($identifier).'|'.(string) $request->ip());
    }
}
