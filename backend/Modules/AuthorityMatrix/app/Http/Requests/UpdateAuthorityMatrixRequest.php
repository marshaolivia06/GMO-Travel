<?php

namespace Modules\AuthorityMatrix\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAuthorityMatrixRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'document_type' => ['required', 'string', 'max:255'],
            'requester_role_id' => ['nullable', 'exists:roles,id'],
            'travel_region' => ['nullable', 'in:Domestic,Singapore,Overseas'],
            'status' => ['boolean'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.step' => ['required', 'integer', 'min:1'],
            'steps.*.role_id' => ['required', 'exists:roles,id'],
            'steps.*.label' => ['required', 'string', 'max:255'],
            'steps.*.area' => ['nullable', 'string', 'max:100'],
            'steps.*.action_type' => ['required', Rule::in(['check', 'approve'])],
            'steps.*.role_level' => ['nullable', 'integer', 'min:1'],
            'steps.*.is_specific_section' => ['boolean'],
            'steps.*.section_id' => ['nullable', 'exists:sections,id'],
            'steps.*.is_specific_supervisor' => ['boolean'],
            'steps.*.supervisor_id' => ['nullable', 'exists:users,id'],
            'steps.*.is_specific_department' => ['boolean'],
            'steps.*.department_id' => ['nullable', 'exists:departments,id'],
            'steps.*.is_specific_division' => ['boolean'],
            'steps.*.division_id' => ['nullable', 'exists:master_division,id'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
