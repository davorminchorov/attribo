<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MerchantPortalCampaign extends Model
{
    /** @use HasFactory<\Database\Factories\CampaignFactory> */
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'name',
        'status',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(MerchantPortalPromoCode::class);
    }

    protected $table = 'campaigns';

    protected static function newFactory()
    {
        return \MerchantPortal\PromoCodeManagement\MerchantPortalCampaignFactory::new();
    }
}
