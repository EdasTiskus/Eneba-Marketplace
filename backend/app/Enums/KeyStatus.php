<?php

namespace App\Enums;

// Lifecycle of a product key: available -> reserved (during checkout) -> sold.
// A failed or expired checkout sends it back to available.
// Values match the product_keys_status_valid CHECK constraint.
enum KeyStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';
}
