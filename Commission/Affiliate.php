<?php

namespace Commission;

use App\Models\User;
use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Database\Factories\AffiliateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }
}
