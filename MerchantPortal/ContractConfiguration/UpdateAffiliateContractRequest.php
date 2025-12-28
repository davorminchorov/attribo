<?php

namespace MerchantPortal\ContractConfiguration;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAffiliateContractRequest extends FormRequest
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
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === 'active') {
                        $exists = AffiliateContract::query()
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
