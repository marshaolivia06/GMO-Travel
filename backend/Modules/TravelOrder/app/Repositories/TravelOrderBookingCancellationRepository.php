<?php

declare(strict_types=1);

namespace Modules\TravelOrder\Repositories;

use Modules\TravelOrder\Models\TravelOrderBookingCancellation;

class TravelOrderBookingCancellationRepository
{
    /** @param array<string, mixed> $data */
    public function create(array $data): TravelOrderBookingCancellation
    {
        return TravelOrderBookingCancellation::create($data);
    }

    public function findOrFailByOrderAndItemType(int $travelOrderId, string $itemType): TravelOrderBookingCancellation
    {
        return TravelOrderBookingCancellation::where('travel_order_id', $travelOrderId)
            ->where('item_type', $itemType)
            ->firstOrFail();
    }
}
