<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Support\Symbols;

final class SymbolsTest extends TestCase
{
    public function test_normalize_keeps_up_to_ten_digits_without_leading_zeros(): void
    {
        $this->assertSame('123', Symbols::normalize('0000123'));
        $this->assertNull(Symbols::normalize('0'));
        $this->assertNull(Symbols::normalize(''));
        $this->assertNull(Symbols::normalize(null));
        $this->assertSame('12', Symbols::normalize('VS 12'));
        $this->assertNull(Symbols::normalize('12345678901'));
    }
}
