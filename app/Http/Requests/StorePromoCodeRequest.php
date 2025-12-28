<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePromoCodeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'affiliate_id' => ['required', 'exists:affiliates,id'],
            'campaign_id' => ['required', 'exists:campaigns,id'],
            'code' => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('promo_codes', 'code')
                    ->where('workspace_id', $this->user()->workspace_id),
            ],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }
}
