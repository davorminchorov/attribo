<?php

namespace MerchantPortal\ContractConfiguration;

use Exception;
use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MerchantPortal\Affiliate;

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
}
