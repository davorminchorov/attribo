<?php

namespace Attribution\Models;

use App\Models\Affiliate;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MerchantPortal\PromoCodeManagement\PromoCode;

class OrderAttribution extends Model
{
    /** @use HasFactory<\Database\Factories\OrderAttributionFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'promo_code_id',
        'affiliate_id',
        'attribution_method',
        'attributed_at',
    ];

    protected function casts(): array
    {
        return [
            'attributed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }
}
