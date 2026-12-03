<?php

namespace Modules\TravelExpenseReport\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\TravelExpenseReport\Models\MasterOtherLimit;

class MasterOtherLimitSeeder extends Seeder
{
    public function run(): void
    {
        $limits = [
            ['item_code' => 'personal_phone', 'item_name' => 'Telepon pribadi', 'region_scope' => 'DN', 'currency' => 'IDR', 'per_day' => 15000, 'max_per_trip' => 60000, 'basis' => 'fixed_entitlement', 'notes' => 'Untuk keperluan pribadi selama perjalanan dinas'],
            ['item_code' => 'personal_phone', 'item_name' => 'Telepon pribadi', 'region_scope' => 'LN', 'currency' => 'SGD', 'per_day' => 5, 'max_per_trip' => 20, 'basis' => 'fixed_entitlement', 'notes' => 'Berlaku untuk semua negara tujuan LN'],
            ['item_code' => 'office_phone', 'item_name' => 'Telepon kantor', 'region_scope' => 'ALL', 'currency' => null, 'per_day' => null, 'max_per_trip' => null, 'basis' => 'actual_bill', 'notes' => 'Boleh ditagihkan ke perusahaan sesuai tagihan'],
            ['item_code' => 'laundry', 'item_name' => 'Laundry', 'region_scope' => 'ALL', 'currency' => null, 'per_day' => null, 'max_per_trip' => null, 'basis' => 'receipt_required', 'notes' => 'At cost, wajib bukti; mulai hari ke-6 sejak keberangkatan (lihat SK Rules: laundry_start_day)'],
            ['item_code' => 'hotel_dinner', 'item_name' => 'Makan malam di hotel', 'region_scope' => 'DN', 'currency' => 'IDR', 'per_day' => 80000, 'max_per_trip' => null, 'basis' => 'receipt_required', 'notes' => 'Per meal, wajib bon; pengecualian bila lebih praktis makan malam di hotel'],
            ['item_code' => 'hotel_dinner', 'item_name' => 'Makan malam di hotel', 'region_scope' => 'LN', 'currency' => 'USD', 'per_day' => 25, 'max_per_trip' => null, 'basis' => 'receipt_required', 'notes' => 'Per meal, wajib bon'],
            ['item_code' => 'hotel_dinner', 'item_name' => 'Makan malam di hotel', 'region_scope' => 'LN-A2-EU', 'currency' => 'EUR', 'per_day' => 22, 'max_per_trip' => null, 'basis' => 'receipt_required', 'notes' => 'Batas EUR 22 untuk Eropa'],
            ['item_code' => 'hotel_dinner', 'item_name' => 'Makan malam di hotel', 'region_scope' => 'LN-SG', 'currency' => 'SGD', 'per_day' => 25, 'max_per_trip' => null, 'basis' => 'receipt_required', 'notes' => 'Per meal, wajib bon'],
        ];

        foreach ($limits as $limit) {
            MasterOtherLimit::updateOrCreate(['item_code' => $limit['item_code'], 'region_scope' => $limit['region_scope']], $limit);
        }
    }
}
