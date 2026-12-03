<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use PHPUnit\Framework\TestCase;

final class RoleNameTest extends TestCase
{
    public function test_it_gives_the_admin_role_every_permission(): void
    {
        $this->assertSame(PermissionName::cases(), RoleName::Admin->permissions());
    }

    public function test_it_keeps_the_member_role_read_only(): void
    {
        $this->assertSame([PermissionName::RolesView], RoleName::Member->permissions());
    }
}
