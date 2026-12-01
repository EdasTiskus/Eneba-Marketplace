<?php

namespace Tests\Unit;

use App\Rules\LuhnCardNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Pure logic, no database or framework needed: a plain PHPUnit unit test.
class LuhnCardNumberTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'success test card' => ['4242424242424242', true],
            'decline test card' => ['4000000000000002', true],
            'Mastercard test card' => ['5555555555554444', true],
            'all ones (user report)' => ['1111111111111111', false],
            'one digit typo' => ['4242424242424241', false],
            'two neighbours swapped' => ['2442424242424242', false],
            'empty' => ['', false],
            'not digits' => ['4242-4242-4242-4242', false],
        ];
    }

    #[DataProvider('numbers')]
    public function test_luhn_checksum(string $number, bool $valid): void
    {
        $this->assertSame($valid, LuhnCardNumber::passes($number));
    }
}
