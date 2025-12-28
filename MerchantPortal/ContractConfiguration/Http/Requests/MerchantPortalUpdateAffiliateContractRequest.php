<?php

namespace MerchantPortal\ContractConfiguration\Http\Requests;

use MerchantPortal\ContractConfiguration\Models\MerchantPortalAffiliateContract;
use Illuminate\Foundation\Http\FormRequest;

class MerchantPortalUpdateAffiliateContractRequest extends FormRequest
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
            'status' => [
                'sometimes',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value === 'active') {
                        $exists = MerchantPortalAffiliateContract::query()
                            ->where('affiliate_id', $this->route('affiliate_contract')->affiliate_id)
                            ->where('status', 'active')
                            ->where('id', '!=', $this->route('affiliate_contract')->id)
                            ->exists();

                        if ($exists) {
                            $fail('The affiliate already has an active contract.');
                        }
                    }
                },
            ],
            'commission_type' => ['sometimes', 'string'],
            'config' => ['sometimes', 'array'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
