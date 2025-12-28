<?php

namespace MerchantPortal\Tests\Unit;

use App\MerchantPortal\Exceptions\InvalidDateRangeException;
use Carbon\Carbon;
use MerchantPortal\DateRange;
use PHPUnit\Framework\TestCase;

class DateRangeTest extends TestCase
{
    public function test_it_creates_date_range_with_start_and_end(): void
    {
        $start = Carbon::parse('2024-01-01');
        $end = Carbon::parse('2024-12-31');

        $range = new DateRange($start, $end);

        $this->assertTrue($start->equalTo($range->startsAt));
        $this->assertTrue($end->equalTo($range->endsAt));
    }

    public function test_it_creates_open_ended_date_range(): void
    {
        $start = Carbon::parse('2024-01-01');

        $range = new DateRange($start);

        $this->assertTrue($start->equalTo($range->startsAt));
        $this->assertNull($range->endsAt);
    }

    public function test_it_throws_exception_when_start_is_after_end(): void
    {
        $this->expectException(InvalidDateRangeException::class);
        $this->expectExceptionMessage('Start date must be before end date');

        new DateRange(
            Carbon::parse('2024-12-31'),
            Carbon::parse('2024-01-01')
        );
    }

    public function test_it_contains_date_within_range(): void
    {
        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertTrue($range->contains(Carbon::parse('2024-06-15')));
        $this->assertTrue($range->contains(Carbon::parse('2024-01-01'))); // Start date
        $this->assertTrue($range->contains(Carbon::parse('2024-12-31'))); // End date
    }

    public function test_it_does_not_contain_date_before_range(): void
    {
        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertFalse($range->contains(Carbon::parse('2023-12-31')));
    }

    public function test_it_does_not_contain_date_after_range(): void
    {
        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertFalse($range->contains(Carbon::parse('2025-01-01')));
    }

    public function test_open_ended_range_contains_future_dates(): void
    {
        $range = new DateRange(Carbon::parse('2024-01-01'));

        $this->assertTrue($range->contains(Carbon::parse('2024-06-15')));
        $this->assertTrue($range->contains(Carbon::parse('2025-01-01')));
        $this->assertTrue($range->contains(Carbon::parse('2030-12-31')));
    }

    public function test_open_ended_range_does_not_contain_dates_before_start(): void
    {
        $range = new DateRange(Carbon::parse('2024-01-01'));

        $this->assertFalse($range->contains(Carbon::parse('2023-12-31')));
    }

    public function test_is_active_with_current_date(): void
    {
        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertTrue($range->isActive(Carbon::parse('2024-06-15')));
        $this->assertFalse($range->isActive(Carbon::parse('2025-01-01')));
    }

    public function test_is_active_uses_now_when_no_date_provided(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-06-15'));

        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertTrue($range->isActive());

        Carbon::setTestNow(); // Reset
    }

    public function test_is_active_returns_false_for_past_range(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-01-01'));

        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertFalse($range->isActive());

        Carbon::setTestNow(); // Reset
    }

    public function test_is_active_returns_false_for_future_range(): void
    {
        Carbon::setTestNow(Carbon::parse('2023-12-31'));

        $range = new DateRange(
            Carbon::parse('2024-01-01'),
            Carbon::parse('2024-12-31')
        );

        $this->assertFalse($range->isActive());

        Carbon::setTestNow(); // Reset
    }

    public function test_open_ended_range_is_always_active_after_start(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-01-01'));

        $range = new DateRange(Carbon::parse('2024-01-01'));

        $this->assertTrue($range->isActive());

        Carbon::setTestNow(); // Reset
    }
}
