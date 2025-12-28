<?php

namespace Integration;

use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Attribution\OrderAttribution;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToWorkspace, HasFactory;

    protected static function newFactory()
    {
        return OrderFactory::new();
    }

    protected $fillable = [
        'workspace_id',
        'external_id',
        'external_event_id',
        'status',
        'needs_review',
        'promo_code_text',
        'attribution_status',
        'subtotal_denars',
        'discount_denars',
        'tax_denars',
        'shipping_denars',
        'total_denars',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'needs_review' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function attribution(): HasOne
    {
        return $this->hasOne(OrderAttribution::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    public function getTotals(): OrderTotals
    {
        return OrderTotals::fromRaw(
            $this->subtotal_denars,
            $this->discount_denars,
            $this->tax_denars,
            $this->shipping_denars,
            $this->total_denars
        );
    }

    public function canBeAttributed(): bool
    {
        return $this->attribution_status === AttributionStatus::Unattributed->value
            && $this->promo_code_text !== null;
    }

    public function markAsNeedsReview(): void
    {
        $this->needs_review = true;
        $this->save();
    }

    public function refund(Money $refundAmount): void
    {
        $total = Money::fromDenars($this->total_denars);

        $this->status = $refundAmount->isGreaterThan($total) || $refundAmount->equals($total)
            ? OrderStatus::Refunded->value
            : OrderStatus::PartiallyRefunded->value;

        $this->save();
    }
}
