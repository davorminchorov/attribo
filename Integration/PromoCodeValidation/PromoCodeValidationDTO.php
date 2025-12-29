<?php

namespace Integration\PromoCodeValidation;

final readonly class PromoCodeValidationDTO
{
    public function __construct(
        public bool $valid,
        public ?string $code,
        public ?int $affiliateId,
        public ?string $message
    ) {}
}
