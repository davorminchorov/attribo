<?php

namespace AffiliatePortal\OrdersEarnings;

use AffiliatePortal\CommissionEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetAffiliateEarningsHandler
{
    public function handle(GetAffiliateEarningsQuery $query): LengthAwarePaginator
    {
        return CommissionEntry::query()
            ->where('affiliate_id', $query->affiliateId)
            ->with(['order' => function ($query): void {
                $query->select('id', 'external_id', 'total_denars', 'occurred_at');
            }])
            ->latest('occurred_at')
            ->paginate(20)
            ->through(fn ($entry): CommissionEntryDTO => new CommissionEntryDTO(
                id: $entry->id,
                orderExternalId: $entry->order?->external_id,
                orderTotal: $entry->order?->total_denars,
                amount: $entry->amount_denars,
                type: $entry->type,
                reason: $entry->reason,
                occurredAt: $entry->occurred_at->toDateTimeImmutable()
            ));
    }
}
