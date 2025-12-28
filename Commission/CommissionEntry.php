<?php

namespace Commission;

use App\Models\Workspace;
use Commission\Factories\CommissionEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Integration\Order;
use MerchantPortal\Affiliate;

final class CommissionEntry extends Model
{
    /** @use HasFactory<CommissionEntryFactory> */
    use HasFactory;

    /**
     * @var array<int, object>
     */
    private array $recordedEvents = [];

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

    /**
     * Create a refund adjustment based on this earning entry.
     *
     * @param  int  $refundedDenars  The amount refunded in denars
     * @param  int  $orderTotalDenars  The original order total in denars
     * @param  string  $externalEventId  The external event ID for idempotency
     * @return self The created adjustment entry
     *
     * @throws \App\Commission\Exceptions\CannotCreateAdjustmentException If this is not an earning entry
     */
    public function createRefundAdjustment(
        int $refundedDenars,
        int $orderTotalDenars,
        string $externalEventId
    ): self {
        // Business rule: Can only adjust earning entries
        if ($this->type !== 'earning') {
            throw \App\Commission\Exceptions\CannotCreateAdjustmentException::fromNonEarningEntry($this->type);
        }

        // Calculate refund ratio
        $ratio = $orderTotalDenars > 0
            ? min(max($refundedDenars / $orderTotalDenars, 0), 1)
            : 0;

        // Calculate adjustment amount (negative)
        $adjustmentAmount = -(int) round($this->amount_denars * $ratio);

        // Create adjustment entry
        $adjustment = self::create([
            'workspace_id' => $this->workspace_id,
            'affiliate_id' => $this->affiliate_id,
            'order_id' => $this->order_id,
            'external_event_id' => $externalEventId,
            'type' => 'adjustment',
            'reason' => 'refund',
            'amount_denars' => $adjustmentAmount,
            'occurred_at' => new \DateTimeImmutable(),
            'rule_snapshot' => array_merge($this->rule_snapshot ?? [], [
                'refunded_denars' => $refundedDenars,
                'refund_ratio' => $ratio,
                'original_earning_id' => $this->id,
            ]),
        ]);

        // Note: We could record a CommissionAdjusted event here if needed in the future
        // $this->recordEvent(new CommissionAdjusted(...));

        return $adjustment;
    }

    /**
     * Record a domain event for later dispatching.
     *
     * @param  object  $event  The event to record
     */
    private function recordEvent(object $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /**
     * Release and clear all recorded events.
     *
     * @return array<int, object> The recorded events
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
