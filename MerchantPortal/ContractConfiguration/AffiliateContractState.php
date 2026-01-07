<?php

namespace MerchantPortal\ContractConfiguration;

use App\Shared\Currency;
use Commission\CommissionRate;
use Commission\Money as CommissionMoney;
use DateTimeInterface;
use Integration\OrderTotals;
use MerchantPortal\DateRange;

final readonly class AffiliateContractState
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        public ?int $id,
        public int $workspaceId,
        public int $affiliateId,
        public string $status,
        public string $commissionType,
        public array $config,
        public DateTimeInterface $startsAt,
        public ?DateTimeInterface $endsAt,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $updatedAt = null,
    ) {}

    public static function fromEloquent(AffiliateContract $contract): self
    {
        return new self(
            id: $contract->id,
            workspaceId: $contract->workspace_id,
            affiliateId: $contract->affiliate_id,
            status: $contract->status,
            commissionType: $contract->commission_type,
            config: $contract->config,
            startsAt: $contract->starts_at,
            endsAt: $contract->ends_at,
            createdAt: $contract->created_at,
            updatedAt: $contract->updated_at,
        );
    }

    public function toEloquentArray(): array
    {
        return [
            'workspace_id' => $this->workspaceId,
            'affiliate_id' => $this->affiliateId,
            'status' => $this->status,
            'commission_type' => $this->commissionType,
            'config' => $this->config,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
        ];
    }

    /**
     * Get the contract's date range as a value object.
     */
    public function getDateRange(): DateRange
    {
        return new DateRange($this->startsAt, $this->endsAt);
    }

    /**
     * Check if this contract is active at a specific date.
     */
    public function isActiveAt(DateTimeInterface $date): bool
    {
        return $this->status === 'active'
            && $this->getDateRange()->contains($date);
    }

    /**
     * Get the commission rate configuration as a value object.
     */
    public function getCommissionRate(): CommissionRate
    {
        return match ($this->commissionType) {
            'percent_net' => CommissionRate::percentage($this->config['percent'] ?? 0),
            'fixed_per_order' => CommissionRate::fixed(
                $this->config['fixed_amount'] ?? 0,
                Currency::from($this->config['currency'] ?? 'MKD')
            ),
        };
    }

    /**
     * Calculate commission amount for an order based on this contract's rules.
     */
    public function calculateCommission(OrderTotals $totals): CommissionMoney
    {
        $basis = match ($this->commissionType) {
            'percent_net' => CommissionMoney::fromMinorUnits(
                $totals->getNetAmount()->toMinorUnits(),
                $totals->currency()
            ),
            'fixed_per_order' => CommissionMoney::fromMinorUnits(0, $totals->currency()),
        };

        return $this->getCommissionRate()->calculate($basis);
    }
}
