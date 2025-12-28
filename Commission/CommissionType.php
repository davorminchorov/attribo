<?php

namespace Commission;

enum CommissionType: string
{
    case PercentNet = 'percent_net';
    case FixedPerOrder = 'fixed_per_order';
}
