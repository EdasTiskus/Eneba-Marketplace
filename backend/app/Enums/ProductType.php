<?php

namespace App\Enums;

// What kind of item a product is. The string values match the
// products_type_valid CHECK constraint in the database.
enum ProductType: string
{
    case Game = 'game';
    case Dlc = 'dlc';
    case GiftCard = 'gift_card';
}
