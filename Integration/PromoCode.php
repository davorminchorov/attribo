<?php

namespace Integration;

use App\Models\Workspace;
use Attribution\OrderAttribution;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MerchantPortal\PromoCodeManagement\Campaign;
use MerchantPortal\PromoCodeManagement\PromoCodeFactory;

final class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    protected $table = 'promo_codes';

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
        return $this->belongsTo(Campaign::class);
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(OrderAttribution::class);
    }

    protected static function newFactory(): Factory|PromoCodeFactory
    {
        return PromoCodeFactory::new();
    }
}
