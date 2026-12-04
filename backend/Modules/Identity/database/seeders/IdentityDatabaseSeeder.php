<?php

declare(strict_types=1);

namespace Modules\Identity\Database\Seeders;

use Database\Seeders\RoleSeeder;
use Illuminate\Database\Seeder;

class IdentityDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
    }
}
