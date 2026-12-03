<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BlameableAuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stamps_the_signed_in_actor_on_create_update_and_delete(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);

        $role = Role::query()->create(['name' => 'auditor', 'guard_name' => 'web']);
        $this->assertSame($actor->getKey(), $role->created_by);

        $role->update(['name' => 'reviewer']);
        $this->assertSame($actor->getKey(), $role->refresh()->updated_by);

        $role->delete();
        $this->assertSame($actor->getKey(), Role::withTrashed()->findOrFail($role->getKey())->deleted_by);
    }

    public function test_it_leaves_the_actor_empty_without_a_session(): void
    {
        $role = Role::query()->create(['name' => 'auditor', 'guard_name' => 'web']);

        $this->assertNull($role->created_by);
    }
}
