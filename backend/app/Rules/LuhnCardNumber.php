<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Card number checksum (Luhn / "mod 10"), checked BEFORE any charge attempt.
 *
 * The last digit of a card number is a check digit. From the right, double
 * every second digit (subtract 9 if the result is > 9) and add everything up:
 * a valid number gives a multiple of 10. This catches almost every single-digit
 * typo and swapped neighbours, so "Invalid card number" (our validation) is
 * kept apart from "Your card was declined" (the bank's decision).
 */
class LuhnCardNumber implements ValidationRule
{
    public static function passes(string $digits): bool
    {
        if ($digits === '' || ! ctype_digit($digits)) {
            return false;
        }

        $sum = 0;
        $double = false;   // the rightmost digit (the check digit) isn't doubled
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $digit = (int) $digits[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::passes((string) $value)) {
            $fail('Invalid card number. Please check the digits.');
        }
    }
}
