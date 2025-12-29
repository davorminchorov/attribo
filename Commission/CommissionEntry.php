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
        'amount',
        'currency',
        'occurred_at',
        'rule_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'currency' => \App\Shared\Currency::class,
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
     * @param  int  $refundedAmount  The amount refunded in minor units
     * @param  int  $orderTotalAmount  The original order total in minor units
     * @param  \App\Shared\Currency  $currency  The currency of the refund
     * @param  string  $externalEventId  The external event ID for idempotency
     * @return self The created adjustment entry
     *
     * @throws \App\Commission\Exceptions\CannotCreateAdjustmentException If this is not an earning entry
     * @throws \App\Commission\Exceptions\CurrencyMismatchException If currencies don't match
     */
    public function createRefundAdjustment(
        int $refundedAmount,
        int $orderTotalAmount,
        \App\Shared\Currency $currency,
        string $externalEventId
    ): self {
        // Business rule: Can only adjust earning entries
        if ($this->type !== 'earning') {
            throw \App\Commission\Exceptions\CannotCreateAdjustmentException::fromNonEarningEntry($this->type);
        }

        // Validate currency matches
        if ($this->currency !== $currency) {
            throw \App\Commission\Exceptions\CurrencyMismatchException::forRefundAdjustment(
                $this->currency,
                $currency
            );
        }

        // Calculate refund ratio
        $ratio = $orderTotalAmount > 0
            ? min(max($refundedAmount / $orderTotalAmount, 0), 1)
            : 0;

        // Calculate adjustment amount (negative)
        $adjustmentAmount = -(int) round($this->amount * $ratio);

        // Create adjustment entry
        $adjustment = self::create([
            'workspace_id' => $this->workspace_id,
            'affiliate_id' => $this->affiliate_id,
            'order_id' => $this->order_id,
            'external_event_id' => $externalEventId,
            'type' => 'adjustment',
            'reason' => 'refund',
            'amount' => $adjustmentAmount,
            'currency' => $this->currency->value,
            'occurred_at' => new \DateTimeImmutable,
            'rule_snapshot' => array_merge($this->rule_snapshot ?? [], [
                'refunded_amount' => $refundedAmount,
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
