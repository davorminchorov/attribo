<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MerchantPortalPromoCode extends Model
{
    /** @use HasFactory<\Database\Factories\PromoCodeFactory> */
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'affiliate_id',
        'campaign_id',
        'code',
        'status',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MerchantPortalCampaign::class);
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(OrderAttribution::class);
    }

    protected $table = 'promo_codes';

    protected static function newFactory()
    {
        return \MerchantPortal\PromoCodeManagement\MerchantPortalPromoCodeFactory::new();
    }
}
