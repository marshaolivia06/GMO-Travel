<?php

namespace Modules\AuthorityMatrix\Database\Seeders;

use Illuminate\Database\Seeder;

class AuthorityMatrixDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            TerTravelOrderApprovalMatrixSeeder::class,
        ]);
    }
}
