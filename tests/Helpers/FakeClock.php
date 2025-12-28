<?php

namespace Tests\Helpers;

use App\Time\ClockInterface;
use Carbon\Carbon;

final class FakeClock implements ClockInterface
{
    private Carbon $currentTime;

    public function __construct(?Carbon $currentTime = null)
    {
        $this->currentTime = $currentTime ?? Carbon::now();
    }

    public function now(): Carbon
    {
        return $this->currentTime->copy();
    }

    public function setNow(Carbon $time): void
    {
        $this->currentTime = $time;
    }

    public function travel(int $seconds): void
    {
        $this->currentTime = $this->currentTime->copy()->addSeconds($seconds);
    }
}
