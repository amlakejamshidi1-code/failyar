<?php

namespace Tests\Unit;

use App\Support\Digits;
use Tests\TestCase;

class DigitsTest extends TestCase
{
    public function test_it_normalizes_persian_and_arabic_digits(): void
    {
        $this->assertSame('1405', Digits::toLatin('۱۴۰۵'));
        $this->assertSame('1405', Digits::toLatin('١٤٠٥'));
    }

    public function test_it_normalizes_money_input(): void
    {
        $this->assertSame('18500000000', Digits::normalizeAmount('۱۸,۵۰۰,۰۰۰,۰۰۰'));
        $this->assertSame('18500000000', Digits::normalizeAmount('۱۸٬۵۰۰٬۰۰۰٬۰۰۰'));
        $this->assertSame('18500000000', Digits::normalizeAmount(' 18,500,000,000 '));
        $this->assertNull(Digits::normalizeAmount(''));
        $this->assertNull(Digits::normalizeAmount('  '));
    }

    public function test_it_normalizes_decimal_area_input(): void
    {
        $this->assertSame('140.5', Digits::normalizeDecimal('۱۴۰٫۵'));
        $this->assertSame('140.5', Digits::normalizeDecimal('140.5'));
        $this->assertSame('140', Digits::normalizeDecimal('۱۴۰'));
    }

    public function test_it_formats_numbers_with_persian_digits(): void
    {
        $this->assertSame('۱۸,۵۰۰', Digits::formatted(18500));
        $this->assertSame('۱۴۰.۵۰', Digits::formatted(140.5, 2));
        $this->assertSame('—', Digits::formatted(null));
    }
}
