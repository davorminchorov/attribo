<?php

namespace AffiliatePortal;

use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Database\Factories\CommissionEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CommissionEntry extends Model
{
    /** @use HasFactory<CommissionEntryFactory> */
    use BelongsToWorkspace, HasFactory;

    protected static function newFactory()
    {
        return CommissionEntryFactory::new();
    }

    protected $fillable = [
        'workspace_id',
        'affiliate_id',
        'order_id',
        'external_event_id',
        'type',
        'reason',
        'amount_denars',
        'occurred_at',
        'rule_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'rule_snapshot' => 'array',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
