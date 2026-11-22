<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Support\AccountNumber;
use SloukaPetr\Bank\Support\Iban;

final class AccountNumberTest extends TestCase
{
    public function test_czech_account_checksum_and_iban_round_trip(): void
    {
        $account = AccountNumber::parse('000019-2000145399/0800');

        $this->assertTrue($account->isValid());
        $this->assertSame('19', $account->prefix);
        $this->assertSame('2000145399', $account->number);
        $this->assertSame('0800', $account->bankCode);
        $this->assertSame('19-2000145399/0800', $account->format());
        $this->assertSame('19-2000145399', $account->format(withBankCode: false));
        $this->assertSame('CZ6508000000192000145399', $account->toIban());

        $this->assertTrue(Iban::isValid('CZ65 0800 0000 1920 0014 5399'));
        $this->assertFalse(Iban::isValid('CZ6508000000192000145398'));
        $this->assertSame('CZ6508000000192000145399', Iban::normalize('cz65 0800 0000 1920 0014 5399'));

        $restored = Iban::fromCzech($account)->toCzech();

        $this->assertNotNull($restored);
        $this->assertSame('19-2000145399/0800', $restored->format());
    }

    public function test_parse_keeps_an_account_with_a_bad_checksum(): void
    {
        $account = AccountNumber::parse('2000145398/0800');

        $this->assertFalse($account->isValid());
        $this->assertSame('2000145398/0800', $account->format());
        $this->assertNull($account->prefix);
    }

    public function test_parse_rejects_non_numeric_or_too_long_input(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AccountNumber::parse('19-20001453990/0800');
    }

    public function test_parse_rejects_letters(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AccountNumber::parse('19-2000145399/080A');
    }

    public function test_foreign_iban_is_not_a_czech_account(): void
    {
        $iban = new Iban('DE89370400440532013000');

        $this->assertTrue(Iban::isValid($iban->value));
        $this->assertNull($iban->toCzech());
    }
}
