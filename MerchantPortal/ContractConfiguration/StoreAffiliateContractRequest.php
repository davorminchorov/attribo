<?php

namespace MerchantPortal\ContractConfiguration;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAffiliateContractRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === 'active') {
                        $exists = AffiliateContract::query()
                            ->where('affiliate_id', $this->affiliate_id)
                            ->where('status', 'active')
                            ->exists();

                        if ($exists) {
                            $fail('The affiliate already has an active contract.');
                        }
                    }
                },
            ],
            'commission_type' => ['required', 'string'],
            'config' => ['required', 'array'],
            'starts_at' => ['required', 'date'],
        ];
    }
}
