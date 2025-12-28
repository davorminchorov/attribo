<?php

namespace MerchantPortal\ContractConfiguration;

use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Carbon\Carbon;
use Commission\CommissionRate;
use Commission\Money as CommissionMoney;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Integration\OrderTotals;
use MerchantPortal\Affiliate;
use MerchantPortal\DateRange;

class AffiliateContract extends Model
{
    use BelongsToWorkspace, HasFactory;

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
                throw new Exception("Unsupported commission type: {$this->commission_type}");
        }
    }

    public function getDateRange(): DateRange
    {
        return new DateRange($this->starts_at, $this->ends_at);
    }

    public function isActiveAt(Carbon $date): bool
    {
        return $this->status === 'active'
            && $this->getDateRange()->contains($date);
    }

    public function getCommissionRate(): CommissionRate
    {
        return match ($this->commission_type) {
            'percent_net' => CommissionRate::percentage($this->config['percent'] ?? 0),
            'fixed_per_order' => CommissionRate::fixed($this->config['fixed_denars'] ?? 0),
        };
    }

    public function calculateCommission(OrderTotals $totals): CommissionMoney
    {
        $basis = match ($this->commission_type) {
            'percent_net' => CommissionMoney::fromDenars($totals->getNetAmount()->toDenars()),
            'fixed_per_order' => CommissionMoney::fromDenars(0),
        };

        return $this->getCommissionRate()->calculate($basis);
    }
}
