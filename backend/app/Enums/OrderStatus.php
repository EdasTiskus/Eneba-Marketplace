<?php

namespace App\Enums;

// pending -> paid      (payment succeeded, keys sold)
// pending -> failed    (payment declined, keys released)
// pending -> expired   (reservation ran out before payment, keys released)
// Values match the orders_status_valid CHECK constraint.
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
}
