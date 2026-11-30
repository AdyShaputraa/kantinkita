<?php

namespace App\Enums;

enum MidtransOutcome: string
{
    case Paid = 'paid';
    case Pending = 'pending';
    case Cancelled = 'cancelled';
    case Review = 'review';
    case Ignored = 'ignored';
}
