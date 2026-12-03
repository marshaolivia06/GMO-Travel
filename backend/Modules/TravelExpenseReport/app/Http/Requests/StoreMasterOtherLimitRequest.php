<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMasterOtherLimitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/'],
            'item_name' => ['required', 'string', 'max:255'],
            'region_scope' => ['required', 'string', 'max:20'],
            'currency' => ['nullable', 'required_with:per_day,max_per_trip', 'string', 'in:IDR,USD,SGD,EUR'],
            'per_day' => ['nullable', 'numeric', 'min:0'],
            'max_per_trip' => ['nullable', 'numeric', 'min:0', 'gte:per_day'],
            'basis' => ['required', 'string', 'in:fixed_entitlement,actual_bill,receipt_required,manual_estimate'],
            'notes' => ['nullable', 'string'],
            'effective_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ];
    }
}
