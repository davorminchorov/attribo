<?php

namespace Integration;

final readonly class OrderTotals
{
    public function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $tax,
        public Money $shipping,
        public Money $total
    ) {}

    public static function fromRaw(
        int $subtotalDenars,
        int $discountDenars,
        int $taxDenars,
        int $shippingDenars,
        int $totalDenars
    ): self {
        return new self(
            Money::fromDenars($subtotalDenars),
            Money::fromDenars($discountDenars),
            Money::fromDenars($taxDenars),
            Money::fromDenars($shippingDenars),
            Money::fromDenars($totalDenars)
        );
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
