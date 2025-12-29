<?php

declare(strict_types=1);

namespace Integration;

use App\Integration\Exceptions\MixedCurrencyException;
use App\Shared\Currency;

final readonly class OrderTotals
{
    public function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $tax,
        public Money $shipping,
        public Money $total
    ) {
        // Validate all amounts have same currency
        $currency = $subtotal->currency();

        if ($discount->currency() !== $currency ||
            $tax->currency() !== $currency ||
            $shipping->currency() !== $currency ||
            $total->currency() !== $currency) {
            throw MixedCurrencyException::inOrderTotals([
                'subtotal' => $subtotal->currency(),
                'discount' => $discount->currency(),
                'tax' => $tax->currency(),
                'shipping' => $shipping->currency(),
                'total' => $total->currency(),
            ]);
        }
    }

    public static function fromRaw(
        int $subtotalAmount,
        int $discountAmount,
        int $taxAmount,
        int $shippingAmount,
        int $totalAmount,
        Currency $currency
    ): self {
        return new self(
            Money::fromMinorUnits($subtotalAmount, $currency),
            Money::fromMinorUnits($discountAmount, $currency),
            Money::fromMinorUnits($taxAmount, $currency),
            Money::fromMinorUnits($shippingAmount, $currency),
            Money::fromMinorUnits($totalAmount, $currency)
        );
    }

    public function currency(): Currency
    {
        return $this->subtotal->currency();
    }

    public function needsReview(): bool
    {
        $calculated = $this->subtotal
            ->subtract($this->discount)
            ->add($this->tax)
            ->add($this->shipping);

        return ! $calculated->equals($this->total);
    }

    public function getNetAmount(): Money
    {
        return $this->subtotal
            ->subtract($this->discount)
            ->subtract($this->tax)
            ->subtract($this->shipping);
    }
}
