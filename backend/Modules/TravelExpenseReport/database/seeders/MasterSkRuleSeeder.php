<?php

namespace Modules\TravelExpenseReport\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\TravelExpenseReport\Models\MasterSkRule;

class MasterSkRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['key' => 'max_daily_allowance_days', 'name' => 'Maksimal hari biaya harian per bulan per trip', 'value' => 20, 'unit' => 'hari', 'description' => 'Batas hari Pocket Money; perjalanan boleh lebih dari 20 hari tetapi biaya harian maksimal 20 hari'],
            ['key' => 'laundry_start_day', 'name' => 'Laundry mulai hari ke', 'value' => 6, 'unit' => 'hari', 'description' => 'Laundry dapat dibebankan setelah hari ke-5 sejak hari keberangkatan'],
            ['key' => 'friend_house_reimbursement_percent', 'name' => 'Penggantian menginap di rumah teman', 'value' => 50, 'unit' => 'persen', 'description' => 'Persentase dari tarif hotel acuan di Master Rate'],
            ['key' => 'business_class_min_flight_hours', 'name' => 'Jam terbang Business Class', 'value' => 3, 'unit' => 'jam', 'description' => 'Business Class LN (Grade 20-22) bila jam terbang minimal; validasi kelas tiket perjalanan luar negeri'],
            ['key' => 'travel_advance_min_days_before_departure', 'name' => 'Travel Advance paling lambat sebelum berangkat', 'value' => 3, 'unit' => 'hari', 'description' => 'Validasi tanggal pengajuan Travel Advance di Travel Order'],
            ['key' => 'ter_max_days_after_return', 'name' => 'TER paling lambat setelah kembali', 'value' => 7, 'unit' => 'hari', 'description' => 'Batas waktu pembuatan TER, dasar reminder dan status terlambat'],
        ];

        foreach ($rules as $rule) {
            MasterSkRule::updateOrCreate(['key' => $rule['key']], $rule);
        }
    }
}
