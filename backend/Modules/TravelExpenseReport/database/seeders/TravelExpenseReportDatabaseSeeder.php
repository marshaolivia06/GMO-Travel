<?php

namespace Modules\TravelExpenseReport\Database\Seeders;

use Illuminate\Database\Seeder;

class TravelExpenseReportDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MasterSkRuleSeeder::class,
            MasterOtherLimitSeeder::class,
        ]);
    }
}
