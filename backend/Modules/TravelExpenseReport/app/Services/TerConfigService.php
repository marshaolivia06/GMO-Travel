<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Services;

use Modules\TravelExpenseReport\Models\MasterOtherLimit;
use Modules\TravelExpenseReport\Models\MasterSkRule;
use Modules\TravelOrder\Repositories\MasterRegionRepository;

class TerConfigService
{
    public function __construct(private MasterRegionRepository $regions) {}

    // Aturan TER untuk satu perjalanan - sumber: Master SK Rules & Master Other Limit
    // regionId nullable: tanpa region tetap mengembalikan aturan global (mis. ter_max_days_after_return)
    public function get(?int $regionId): array
    {
        $region = $regionId ? $this->regions->find($regionId) : null;
        $code = $region?->code ?? '';

        // Urutan scope: kode region spesifik -> DN/LN generik -> ALL
        $scopes = $regionId && str_starts_with($code, 'LN') ? [$code, 'LN', 'ALL'] : ($regionId ? [$code, 'ALL'] : []);

        $phone = MasterOtherLimit::resolve('personal_phone', $scopes);
        $laundry = MasterOtherLimit::resolve('laundry', $scopes);
        $hotelDinner = MasterOtherLimit::resolve('hotel_dinner', $scopes);

        return [
            'laundry_start_day' => MasterSkRule::valueOf('laundry_start_day') ?? 6,
            'friend_house_reimbursement_percent' => MasterSkRule::valueOf('friend_house_reimbursement_percent') ?? 50,
            'business_class_min_flight_hours' => MasterSkRule::valueOf('business_class_min_flight_hours') ?? 3,
            'ter_max_days_after_return' => MasterSkRule::valueOf('ter_max_days_after_return') ?? 7,
            'personal_phone' => $phone ? [
                'currency' => $phone->currency ?? ($region?->currency ?? 'IDR'),
                'per_day' => $phone->per_day !== null ? (float) $phone->per_day : null,
                'max_per_trip' => $phone->max_per_trip !== null ? (float) $phone->max_per_trip : null,
                'basis' => $phone->basis,
            ] : null,
            'laundry' => $laundry ? ['basis' => $laundry->basis] : null,
            'hotel_dinner' => $hotelDinner ? [
                'currency' => $hotelDinner->currency ?? ($region?->currency ?? 'IDR'),
                'per_day' => $hotelDinner->per_day !== null ? (float) $hotelDinner->per_day : null,
                'basis' => $hotelDinner->basis,
            ] : null,
        ];
    }
}
