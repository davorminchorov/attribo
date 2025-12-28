<?php

namespace Integration\PromoCodeValidation;

use App\Bus\Query;

readonly class ValidatePromoCodeQuery implements Query
{
    public function __construct(
        public int $workspaceId,
        public string $code
    ) {}
}
