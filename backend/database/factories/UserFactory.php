<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AuthSource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'auth_source' => AuthSource::Local,
            'external_id' => null,
            'title' => fake()->jobTitle(),
            'directory_department' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function fromDirectory(): static
    {
        return $this->state(fn (array $attributes): array => [
            'auth_source' => AuthSource::Ldap,
            'external_id' => fake()->unique()->uuid(),
            'password' => null,
        ]);
    }

    public function deactivated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
