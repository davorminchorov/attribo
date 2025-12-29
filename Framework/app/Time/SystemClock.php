<?php

namespace App\Time;

use Carbon\Carbon;

final readonly class SystemClock implements ClockInterface
{
    public function now(): Carbon
    {
        return Carbon::now();
    }
}
