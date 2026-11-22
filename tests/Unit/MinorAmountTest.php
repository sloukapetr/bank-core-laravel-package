<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Exceptions\InvalidAmount;
use SloukaPetr\Bank\Support\MinorAmount;

final class MinorAmountTest extends TestCase
{
    public function test_from_decimal_parses_text_without_float_math(): void
    {
        $this->assertSame(123450, MinorAmount::fromDecimal('1234.5'));
        $this->assertSame(-123450, MinorAmount::fromDecimal('-1 234,50'));
        $this->assertSame(2, MinorAmount::fromDecimal('0.02'));
        $this->assertSame(123450, MinorAmount::fromDecimal('1.234,50'));
    }

    public function test_from_decimal_rejects_extra_fraction_digits_and_text(): void
    {
        $this->expectException(InvalidAmount::class);

        MinorAmount::fromDecimal('1.005');
    }

    public function test_from_decimal_rejects_text_that_is_not_a_number(): void
    {
        $this->expectException(InvalidAmount::class);

        MinorAmount::fromDecimal('abc');
    }

    public function test_invalid_amount_message_does_not_echo_the_input(): void
    {
        $secret = 'fixture-token-9f3a';

        try {
            MinorAmount::fromDecimal($secret);
            $this->fail('Expected an invalid amount.');
        } catch (InvalidAmount $exception) {
            $this->assertStringNotContainsString($secret, $exception->getMessage());
        }
    }

    public function test_to_decimal_pads_to_two_places(): void
    {
        $this->assertSame('1234.50', MinorAmount::toDecimal(123450));
        $this->assertSame('-1234.50', MinorAmount::toDecimal(-123450));
        $this->assertSame('0.02', MinorAmount::toDecimal(2));
        $this->assertSame('0.00', MinorAmount::toDecimal(0));
    }
}
