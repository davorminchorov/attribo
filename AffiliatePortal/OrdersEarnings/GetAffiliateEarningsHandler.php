<?php

declare(strict_types=1);

namespace AffiliatePortal\OrdersEarnings;

use AffiliatePortal\CommissionEntry;
use App\Shared\Currency;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetAffiliateEarningsHandler
{
    public function handle(GetAffiliateEarningsQuery $query): LengthAwarePaginator
    {
        return CommissionEntry::query()
            ->where('affiliate_id', $query->affiliateId)
            ->with(['order' => function ($query): void {
                $query->select('id', 'external_id', 'total_amount', 'currency', 'occurred_at');
            }])
            ->latest('occurred_at')
            ->paginate(20)
            ->through(fn ($entry): CommissionEntryDTO => new CommissionEntryDTO(
                id: $entry->id,
                orderExternalId: $entry->order?->external_id,
                orderTotal: $entry->order?->total_amount,
                orderCurrency: $entry->order?->currency ? Currency::from($entry->order->currency) : null,
                amount: $entry->amount,
                currency: Currency::from($entry->currency),
                type: $entry->type,
                reason: $entry->reason,
                occurredAt: $entry->occurred_at->toDateTimeImmutable()
            ));
    }
}
