<?php

namespace Modules\AnnualTicket\Http\Requests;

class ResubmitAnnualTicketRequest extends StoreAnnualTicketRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }
}
