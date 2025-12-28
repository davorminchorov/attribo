<?php

namespace MerchantPortal\PromoCodeManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MerchantPortalStorePromoCodeRequest extends FormRequest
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
            'affiliate_id' => [
                'required',
                Rule::exists('affiliates', 'id')->where('workspace_id', $this->user()->workspace_id),
            ],
            'campaign_id' => [
                'required',
                Rule::exists('campaigns', 'id')->where('workspace_id', $this->user()->workspace_id),
            ],
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('promo_codes', 'code')
                    ->where('workspace_id', $this->user()->workspace_id),
            ],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }
}
