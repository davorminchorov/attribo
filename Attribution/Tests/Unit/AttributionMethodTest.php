<?php

namespace Attribution\Tests\Unit;

use Attribution\AttributionMethod;
use PHPUnit\Framework\TestCase;

class AttributionMethodTest extends TestCase
{
    public function test_it_has_promo_code_case(): void
    {
        $method = AttributionMethod::PromoCode;

        $this->assertEquals('promo_code', $method->value);
    }

    public function test_it_has_manual_case(): void
    {
        $method = AttributionMethod::Manual;

        $this->assertEquals('manual', $method->value);
    }

    public function test_it_can_be_created_from_string_value(): void
    {
        $promoCode = AttributionMethod::from('promo_code');
        $manual = AttributionMethod::from('manual');

        $this->assertSame(AttributionMethod::PromoCode, $promoCode);
        $this->assertSame(AttributionMethod::Manual, $manual);
    }

    public function test_it_throws_exception_for_invalid_value(): void
    {
        $this->expectException(\ValueError::class);

        AttributionMethod::from('invalid');
    }

    public function test_it_can_try_from_string_value(): void
    {
        $promoCode = AttributionMethod::tryFrom('promo_code');
        $manual = AttributionMethod::tryFrom('manual');
        $invalid = AttributionMethod::tryFrom('invalid');

        $this->assertSame(AttributionMethod::PromoCode, $promoCode);
        $this->assertSame(AttributionMethod::Manual, $manual);
        $this->assertNull($invalid);
    }

    public function test_it_returns_all_cases(): void
    {
        $cases = AttributionMethod::cases();

        $this->assertCount(2, $cases);
        $this->assertContains(AttributionMethod::PromoCode, $cases);
        $this->assertContains(AttributionMethod::Manual, $cases);
    }
}
