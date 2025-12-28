<?php

namespace App\Time;

use Carbon\Carbon;

interface ClockInterface
{
    public function now(): Carbon;
}
