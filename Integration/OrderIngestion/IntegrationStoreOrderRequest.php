<?php

namespace Integration\OrderIngestion;

use Illuminate\Foundation\Http\FormRequest;

class IntegrationStoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'external_id' => ['required', 'string'],
            'event_id' => ['required', 'string'],
            'status' => ['required', 'string', 'in:paid,refunded,partially_refunded,cancelled'],
            'promo_code' => ['nullable', 'string'],
            'subtotal' => ['required', 'integer'],
            'discount' => ['required', 'integer'],
            'tax' => ['required', 'integer'],
            'shipping' => ['required', 'integer'],
            'total' => ['required', 'integer'],
            'currency' => ['required', 'string', 'in:MKD'],
            'occurred_at' => ['required', 'date'],
        ];
    }
}
