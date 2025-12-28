<?php

namespace AffiliatePortal\OrdersEarnings;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class CommissionEntryTransformer
{
    public function transform(CommissionEntryDTO $dto): array
    {
        return [
            'id' => $dto->id,
            'order_external_id' => $dto->orderExternalId,
            'order_total' => $dto->orderTotal,
            'amount' => $dto->amount,
            'type' => $dto->type,
            'reason' => $dto->reason,
            'occurred_at' => $dto->occurredAt,
        ];
    }

    public function transformMany(array $dtos): array
    {
        return array_map(fn ($dto) => $this->transform($dto), $dtos);
    }

    public function transformPaginated(LengthAwarePaginator $paginator): LengthAwarePaginator
    {
        return $paginator->through(fn (CommissionEntryDTO $dto) => $this->transform($dto));
    }
}
