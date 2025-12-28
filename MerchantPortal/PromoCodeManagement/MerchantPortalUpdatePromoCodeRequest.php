<?php

namespace MerchantPortal\PromoCodeManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MerchantPortalUpdatePromoCodeRequest extends FormRequest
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
            'code' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('promo_codes', 'code')
                    ->where('workspace_id', $this->user()->workspace_id)
                    ->ignore($this->route('promo_code')),
            ],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
        ];
    }
}
