<?php

namespace MerchantPortal\ContractConfiguration\Models;

use App\Models\Affiliate;
use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantPortalAffiliateContract extends Model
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
        return \MerchantPortal\ContractConfiguration\Factories\MerchantPortalAffiliateContractFactory::new();
    }
}
