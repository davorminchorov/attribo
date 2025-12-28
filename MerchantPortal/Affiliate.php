<?php

namespace MerchantPortal;

use App\Models\User;
use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Attribution\OrderAttribution;
use Commission\CommissionEntry;
use Database\Factories\AffiliateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\PromoCodeManagement\PromoCode;

final class Affiliate extends Model
{
    /** @use HasFactory<AffiliateFactory> */
    use BelongsToWorkspace, HasFactory;

    protected static function newFactory()
    {
        return AffiliateFactory::new();
    }

    protected $fillable = [
        'workspace_id',
        'user_id',
        'display_name',
        'status',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(AffiliateContract::class);
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(AffiliateContract::class)->where('status', 'active');
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    public function orderAttributions(): HasMany
    {
        return $this->hasMany(OrderAttribution::class);
    }
}
