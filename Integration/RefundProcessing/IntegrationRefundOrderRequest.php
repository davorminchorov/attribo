<?php

namespace Integration\RefundProcessing;

use Illuminate\Foundation\Http\FormRequest;

class IntegrationRefundOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'string'],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'in:MKD'],
            'occurred_at' => ['required', 'date'],
        ];
    }
}
