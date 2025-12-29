<?php

namespace MerchantPortal\ContractConfiguration;

use App\MerchantPortal\ContractConfiguration\Exceptions\UnsupportedCommissionTypeException;
use App\Models\Workspace;
use Carbon\Carbon;
use Commission\CommissionRate;
use Commission\Money as CommissionMoney;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Integration\OrderTotals;
use MerchantPortal\Affiliate;
use MerchantPortal\DateRange;

final class AffiliateContract extends Model
{
    use HasFactory;

    /**
     * @var array<int, object>
     */
    private array $recordedEvents = [];

    protected $table = 'affiliate_contracts';

    protected $fillable = [
        'workspace_id',
        'affiliate_id',
        'status',
        'commission_type',
        'config',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    protected static function newFactory()
    {
        return AffiliateContractFactory::new();
    }

    /**
     * Calculate commission amount in denars based on order totals.
     */
    public function calculateCommissionDenars(int $subtotalDenars, int $discountDenars, int $taxDenars, int $shippingDenars): int
    {
        switch ($this->commission_type) {
            case 'percent_net':
                $netDenars = max(0, $subtotalDenars - $discountDenars - $taxDenars - $shippingDenars);
                $percent = $this->config['percent'] ?? 0;

                return (int) round($netDenars * $percent / 100);

            case 'fixed_per_order':
                return $this->config['fixed_denars'] ?? 0;

            default:
                throw UnsupportedCommissionTypeException::create($this->commission_type);
        }
    }

    /**
     * Get the contract's date range as a value object.
     *
     * @return DateRange The contract's validity period (starts_at to ends_at)
     */
    public function getDateRange(): DateRange
    {
        return new DateRange($this->starts_at, $this->ends_at);
    }

    /**
     * Check if this contract is active at a specific date.
     *
     * A contract is active if its status is 'active' and the given date
     * falls within the contract's date range.
     *
     * @param  Carbon  $date  The date to check
     * @return bool True if the contract is active at the given date, false otherwise
     */
    public function isActiveAt(Carbon $date): bool
    {
        return $this->status === 'active'
            && $this->getDateRange()->contains($date);
    }

    /**
     * Get the commission rate configuration as a value object.
     *
     * @return CommissionRate The commission rate (percentage or fixed)
     */
    public function getCommissionRate(): CommissionRate
    {
        return match ($this->commission_type) {
            'percent_net' => CommissionRate::percentage($this->config['percent'] ?? 0),
            'fixed_per_order' => CommissionRate::fixed(
                $this->config['fixed_amount'] ?? 0,
                \App\Shared\Currency::from($this->config['currency'] ?? 'MKD')
            ),
        };
    }

    /**
     * Calculate commission amount for an order based on this contract's rules.
     *
     * The calculation depends on the commission type:
     * - percent_net: Applies the configured percentage to the order's net amount
     * - fixed_per_order: Returns the configured fixed amount
     *
     * @param  OrderTotals  $totals  The order totals to calculate commission from
     * @return CommissionMoney The calculated commission amount
     */
    public function calculateCommission(OrderTotals $totals): CommissionMoney
    {
        $basis = match ($this->commission_type) {
            'percent_net' => CommissionMoney::fromMinorUnits(
                $totals->getNetAmount()->toMinorUnits(),
                $totals->currency()
            ),
            'fixed_per_order' => CommissionMoney::fromMinorUnits(0, $totals->currency()),
        };

        return $this->getCommissionRate()->calculate($basis);
    }

    /**
     * Establish a new affiliate contract.
     *
     * @param  int  $workspaceId  The workspace ID
     * @param  int  $affiliateId  The affiliate ID
     * @param  string  $status  The contract status (active, inactive, etc.)
     * @param  string  $commissionType  The commission type (percent_net, fixed_per_order)
     * @param  array<string, mixed>  $config  The commission configuration
     * @param  \DateTimeInterface  $startsAt  When the contract starts
     * @param  \DateTimeInterface|null  $endsAt  When the contract ends (null for indefinite)
     * @return self The established contract
     */
    public static function establish(
        int $workspaceId,
        int $affiliateId,
        string $status,
        string $commissionType,
        array $config,
        \DateTimeInterface $startsAt,
        ?\DateTimeInterface $endsAt
    ): self {
        $contract = new self;
        $contract->workspace_id = $workspaceId;
        $contract->affiliate_id = $affiliateId;
        $contract->status = $status;
        $contract->commission_type = $commissionType;
        $contract->config = $config;
        $contract->starts_at = $startsAt;
        $contract->ends_at = $endsAt;
        $contract->save();

        // Future: Record ContractEstablished event
        // $contract->recordEvent(new ContractEstablished(...));

        return $contract;
    }

    /**
     * Reconfigure this contract with new settings.
     *
     * @param  string  $status  The new contract status
     * @param  string  $commissionType  The new commission type
     * @param  array<string, mixed>  $config  The new commission configuration
     * @param  \DateTimeInterface  $startsAt  The new start date
     * @param  \DateTimeInterface|null  $endsAt  The new end date (null for indefinite)
     */
    public function reconfigure(
        string $status,
        string $commissionType,
        array $config,
        \DateTimeInterface $startsAt,
        ?\DateTimeInterface $endsAt
    ): void {
        $this->status = $status;
        $this->commission_type = $commissionType;
        $this->config = $config;
        $this->starts_at = $startsAt;
        $this->ends_at = $endsAt;
        $this->save();

        // Future: Record ContractReconfigured event
        // $this->recordEvent(new ContractReconfigured(...));
    }

    /**
     * Terminate this contract.
     */
    public function terminate(): void
    {
        $this->delete();

        // Future: Record ContractTerminated event
        // $this->recordEvent(new ContractTerminated(...));
    }

    /**
     * Record a domain event for later dispatching.
     *
     * @param  object  $event  The event to record
     */
    private function recordEvent(object $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /**
     * Release and clear all recorded events.
     *
     * @return array<int, object> The recorded events
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
