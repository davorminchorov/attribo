<?php

namespace Integration;

use App\Bus\RecordsEvents;
use App\Models\Workspace;
use App\Traits\BelongsToWorkspace;
use Attribution\OrderAttribution;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Integration\Events\OrderMarkedForReview;
use Integration\Events\OrderRefunded;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToWorkspace, HasFactory, RecordsEvents;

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

    /**
     * Get order totals as a value object.
     *
     * @return OrderTotals The order's totals including subtotal, discount, tax, shipping, and total
     */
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

    /**
     * Check if this order can be attributed to an affiliate.
     *
     * An order can be attributed if it is currently unattributed and has a promo code.
     *
     * @return bool True if the order can be attributed, false otherwise
     */
    public function canBeAttributed(): bool
    {
        return $this->attribution_status === AttributionStatus::Unattributed->value
            && $this->promo_code_text !== null;
    }

    /**
     * Mark this order as needing manual review.
     *
     * This is typically used when there are discrepancies or issues that require
     * merchant intervention (e.g., totals mismatch, missing contract).
     *
     * @param  string  $reason  The reason this order needs review (e.g., 'no_contract', 'zero_total')
     */
    public function markAsNeedsReview(string $reason = 'unknown'): void
    {
        $this->needs_review = true;
        $this->save();

        $this->recordEvent(new OrderMarkedForReview(
            orderId: $this->id,
            reason: $reason,
            occurredAt: new \DateTimeImmutable()
        ));
    }

    /**
     * Process a refund for this order and update its status.
     *
     * The order status will be set to:
     * - Refunded: if the refund amount equals or exceeds the order total
     * - PartiallyRefunded: if the refund amount is less than the order total
     *
     * @param  Money  $refundAmount  The amount being refunded
     */
    public function refund(Money $refundAmount): void
    {
        $total = Money::fromDenars($this->total_denars);

        $this->status = $refundAmount->isGreaterThan($total) || $refundAmount->equals($total)
            ? OrderStatus::Refunded->value
            : OrderStatus::PartiallyRefunded->value;

        $this->save();

        $this->recordEvent(new OrderRefunded(
            orderId: $this->id,
            refundAmount: $refundAmount,
            newStatus: $this->status,
            occurredAt: new \DateTimeImmutable()
        ));
    }
}
