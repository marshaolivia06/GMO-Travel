<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MasterOtherLimitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'region_scope' => $this->region_scope,
            'currency' => $this->currency,
            'per_day' => $this->per_day !== null ? (float) $this->per_day : null,
            'max_per_trip' => $this->max_per_trip !== null ? (float) $this->max_per_trip : null,
            'basis' => $this->basis,
            'notes' => $this->notes,
            'effective_date' => $this->effective_date?->toDateString(),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toDateString(),
            'updated_at' => $this->updated_at?->toDateString(),
        ];
    }
}
