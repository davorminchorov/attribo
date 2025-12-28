<?php

namespace MerchantPortal\PromoCodeManagement;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PromoCode extends Model
{
    /** @use HasFactory<\Database\Factories\PromoCodeFactory> */
    use HasFactory;

    /**
     * @var array<int, object>
     */
    private array $recordedEvents = [];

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

    protected $table = 'promo_codes';

    protected static function newFactory()
    {
        return PromoCodeFactory::new();
    }

    /**
     * Issue a new promo code.
     *
     * @param  int  $workspaceId  The workspace ID
     * @param  int  $affiliateId  The affiliate ID
     * @param  string  $code  The promo code text
     * @param  string  $status  The promo code status (active, inactive, etc.)
     * @return self The issued promo code
     */
    public static function issue(
        int $workspaceId,
        int $affiliateId,
        string $code,
        string $status
    ): self {
        $promoCode = new self();
        $promoCode->workspace_id = $workspaceId;
        $promoCode->affiliate_id = $affiliateId;
        $promoCode->code = $code;
        $promoCode->status = $status;
        $promoCode->save();

        // Future: Record PromoCodeIssued event
        // $promoCode->recordEvent(new PromoCodeIssued(...));

        return $promoCode;
    }

    /**
     * Amend this promo code with new settings.
     *
     * @param  int  $affiliateId  The new affiliate ID
     * @param  string  $code  The new promo code text
     * @param  string  $status  The new status
     */
    public function amend(
        int $affiliateId,
        string $code,
        string $status
    ): void {
        $this->affiliate_id = $affiliateId;
        $this->code = $code;
        $this->status = $status;
        $this->save();

        // Future: Record PromoCodeAmended event
        // $this->recordEvent(new PromoCodeAmended(...));
    }

    /**
     * Revoke this promo code.
     */
    public function revoke(): void
    {
        $this->delete();

        // Future: Record PromoCodeRevoked event
        // $this->recordEvent(new PromoCodeRevoked(...));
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
