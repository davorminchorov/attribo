<?php

namespace App\Http\Requests\Integrations;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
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
