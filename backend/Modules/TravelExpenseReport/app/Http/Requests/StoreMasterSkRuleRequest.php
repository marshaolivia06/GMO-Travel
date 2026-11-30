<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMasterSkRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'value' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
