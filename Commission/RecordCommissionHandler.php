<?php

namespace Commission;

use Attribution\OrderAttribution;
use Commission\Events\CommissionRecorded;
use Illuminate\Support\Facades\DB;
use Integration\Order;
use MerchantPortal\ContractConfiguration\AffiliateContract;

class RecordCommissionHandler
{
    public function handle(RecordCommissionCommand $command): RecordCommissionResult
    {
        return DB::transaction(function () use ($command): RecordCommissionResult {
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);
            $attribution = OrderAttribution::findOrFail($command->attributionId);

            // Idempotency check - return existing commission if already recorded
            $existingCommission = CommissionEntry::where('order_id', $order->id)
                ->where('type', 'earning')
                ->first();

            if ($existingCommission) {
                return new RecordCommissionResult(
                    commission: $existingCommission,
                    wasRecorded: false
                );
            }

            // Find active contract for the order's date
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
                $order->markAsNeedsReview('no_contract');

                return new RecordCommissionResult(
                    commission: null,
                    wasRecorded: false
                );
            }

            // Calculate commission using the contract's aggregate method
            $commission = $contract->calculateCommission($order->getTotals());
            $amountDenars = $commission->toDenars();

            // Create commission entry
            $commission = CommissionEntry::create([
                'workspace_id' => $order->workspace_id,
                'affiliate_id' => $attribution->affiliate_id,
                'order_id' => $order->id,
                'external_event_id' => $order->external_event_id ?? "manual:resolve:{$order->id}:".now()->timestamp,
                'type' => 'earning',
                'reason' => 'order_paid',
                'amount_denars' => $amountDenars,
                'occurred_at' => $order->occurred_at,
                'rule_snapshot' => [
                    'contract_id' => $contract->id,
                    'commission_type' => $contract->commission_type,
                    'config' => $contract->config,
                    'starts_at' => $contract->starts_at?->toIso8601String(),
                    'ends_at' => $contract->ends_at?->toIso8601String(),
                ],
            ]);

            // Dispatch domain event
            event(new CommissionRecorded(
                orderId: $order->id,
                commissionId: $commission->id,
                affiliateId: $commission->affiliate_id,
                amountDenars: $commission->amount_denars,
                occurredAt: new \DateTimeImmutable()
            ));

            return new RecordCommissionResult(
                commission: $commission,
                wasRecorded: true
            );
        });
    }
}
