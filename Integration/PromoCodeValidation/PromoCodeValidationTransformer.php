<?php

namespace Integration\PromoCodeValidation;

final readonly class PromoCodeValidationTransformer
{
    public function transform(PromoCodeValidationDTO $dto): array
    {
        $response = [
            'valid' => $dto->valid,
        ];

        if ($dto->valid) {
            $response['code'] = $dto->code;
            $response['affiliate_id'] = $dto->affiliateId;
        } else {
            $response['message'] = $dto->message;
        }

        return $response;
    }
}
