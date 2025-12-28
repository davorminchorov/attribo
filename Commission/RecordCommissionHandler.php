<?php

namespace Commission;

use App\Bus\DispatchesDomainEvents;
use Attribution\OrderAttribution;
use Illuminate\Support\Facades\DB;
use Integration\Order;
use MerchantPortal\ContractConfiguration\AffiliateContract;

final readonly class RecordCommissionHandler
{
    use DispatchesDomainEvents;

    public function handle(RecordCommissionCommand $command): RecordCommissionResult
    {
        return DB::transaction(function () use ($command): RecordCommissionResult {
            // 1. Idempotency check (handler responsibility - infrastructure)
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

            $existingCommission = CommissionEntry::where('order_id', $order->id)
                ->where('type', 'earning')
                ->first();

            if ($existingCommission) {
                return new RecordCommissionResult(
                    commission: $existingCommission,
                    wasRecorded: false
                );
            }

            // 2. Load required aggregates (handler responsibility - infrastructure)
            $attribution = OrderAttribution::findOrFail($command->attributionId);

            $contract = AffiliateContract::withoutGlobalScopes()
                ->where('affiliate_id', $attribution->affiliate_id)
                ->where('status', 'active')
                ->where('starts_at', '<=', $order->occurred_at)
                ->where(function ($query) use ($order): void {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', $order->occurred_at);
                })
                ->first();

            if (! $contract) {
                // No contract - order will mark itself for review
                $order->markAsNeedsReview('no_contract');
                $this->dispatchEventsFor($order);

                return new RecordCommissionResult(
                    commission: null,
                    wasRecorded: false
                );
            }

            // 3. Execute business logic (aggregate responsibility)
            $externalEventId = $order->external_event_id
                ?? "manual:resolve:{$order->id}:".now()->timestamp;

            $commission = $order->recordCommission(
                contract: $contract,
                attribution: $attribution,
                externalEventId: $externalEventId
            );

            // 4. Dispatch events
            $this->dispatchEventsFor($order);

            return new RecordCommissionResult(
                commission: $commission,
                wasRecorded: $commission !== null
            );
        });
    }
}
