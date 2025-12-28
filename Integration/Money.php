<?php

namespace Integration;

use InvalidArgumentException;

final readonly class Money
{
    public function __construct(private int $denars)
    {
        if ($denars < 0) {
            throw new InvalidArgumentException('Money cannot be negative');
        }
    }

    public static function fromDenars(int $denars): self
    {
        return new self($denars);
    }

    public function toDenars(): int
    {
        return $this->denars;
    }

    public function add(Money $other): Money
    {
        return new self($this->denars + $other->denars);
    }

    public function subtract(Money $other): Money
    {
        return new self($this->denars - $other->denars);
    }

    public function multiply(float $factor): Money
    {
        return new self((int) round($this->denars * $factor));
    }

    public function percentage(float $percent): Money
    {
        return $this->multiply($percent / 100);
    }

    public function equals(Money $other): bool
    {
        return $this->denars === $other->denars;
    }

    public function isGreaterThan(Money $other): bool
    {
        return $this->denars > $other->denars;
    }
}
