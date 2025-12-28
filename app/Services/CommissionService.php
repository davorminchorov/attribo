<?php

namespace App\Services;

use App\Models\CommissionEntry;
use App\Models\Order;
use App\Models\OrderAttribution;
use Exception;
use Illuminate\Support\Facades\DB;
use MerchantPortal\ContractConfiguration\MerchantPortalAffiliateContract;

class CommissionService
{
    /**
     * Calculate and record commission for an attributed order.
     */
    public function recordCommissionForOrder(Order $order, OrderAttribution $attribution): ?CommissionEntry
    {
        return DB::transaction(function () use ($order, $attribution) {
            // Check if commission already exists for this order to ensure idempotency
            $existingCommission = CommissionEntry::where('order_id', $order->id)
                ->where('type', 'earning')
                ->first();

            if ($existingCommission) {
                return $existingCommission;
            }

            $contract = MerchantPortalAffiliateContract::withoutGlobalScopes()
                ->where('affiliate_id', $attribution->affiliate_id)
                ->where('status', 'active')
                ->where('starts_at', '<=', $order->occurred_at)
                ->where(function ($query) use ($order) {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', $order->occurred_at);
                })
                ->first();

            if (! $contract) {
                $order->needs_review = true;
                $order->save();

                return null;
            }

            $amountDenars = $this->calculateCommissionAmount($order, $contract);

            return CommissionEntry::create([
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
        });
    }

    /**
     * Record a negative adjustment for a refund.
     */
    public function recordAdjustmentForRefund(Order $order, int $refundedDenars, string $externalEventId): ?CommissionEntry
    {
        $originalEarning = CommissionEntry::where('order_id', $order->id)
            ->where('type', 'earning')
            ->first();

        if (! $originalEarning) {
            return null;
        }

        $ratio = 0;
        if ($order->total_denars > 0) {
            $ratio = min(max($refundedDenars / $order->total_denars, 0), 1);
        } else {
            $order->needs_review = true;
            $order->save();
        }

        $adjustmentAmount = -(int) round($originalEarning->amount_denars * $ratio);

        return CommissionEntry::create([
            'workspace_id' => $order->workspace_id,
            'affiliate_id' => $originalEarning->affiliate_id,
            'order_id' => $order->id,
            'external_event_id' => $externalEventId,
            'type' => 'adjustment',
            'reason' => 'refund',
            'amount_denars' => $adjustmentAmount,
            'occurred_at' => now(),
            'rule_snapshot' => array_merge($originalEarning->rule_snapshot ?? [], [
                'refunded_denars' => $refundedDenars,
                'refund_ratio' => $ratio,
            ]),
        ]);
    }

    /**
     * Calculate the commission amount based on contract type and order totals.
     */
    protected function calculateCommissionAmount(Order $order, MerchantPortalAffiliateContract $contract): int
    {
        switch ($contract->commission_type) {
            case 'percent_net':
                $netDenars = max(0, $order->subtotal_denars - $order->discount_denars - $order->tax_denars - $order->shipping_denars);
                $percent = $contract->config['percent'] ?? 0;

                return (int) round($netDenars * $percent / 100);

            case 'fixed_per_order':
                return $contract->config['fixed_denars'] ?? 0;

            default:
                throw new Exception("Unsupported commission type: {$contract->commission_type}");
        }
    }
}
