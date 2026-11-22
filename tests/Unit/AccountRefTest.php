<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Credentials;

final class AccountRefTest extends TestCase
{
    public function test_key_normalizes_the_czech_account_number(): void
    {
        $account = AccountRef::fromAccountNumber('000019-2000145399/0800');

        $this->assertSame('19-2000145399/0800', $account->key());
        $this->assertSame('CZ6508000000192000145399', $account->iban);
    }

    public function test_key_requires_an_account_number_or_iban(): void
    {
        $account = new AccountRef(null, null, null);

        $this->expectException(InvalidArgumentException::class);

        $account->key();
    }

    public function test_same_account_matches_a_czech_number_with_its_iban(): void
    {
        $czech = AccountRef::fromAccountNumber('19-2000145399/0800');
        $iban = new AccountRef(null, null, 'CZ65 0800 0000 1920 0014 5399');
        $other = AccountRef::fromAccountNumber('2000000018/2010');

        $this->assertTrue($czech->sameAccountAs($iban));
        $this->assertTrue($iban->sameAccountAs($czech));
        $this->assertFalse($czech->sameAccountAs($other));
    }

    public function test_with_credentials_and_meta_leave_the_original_unchanged(): void
    {
        $original = AccountRef::fromAccountNumber('19-2000145399/0800');
        $credentials = Credentials::of(['token' => 'fixture-token-9f3a']);
        $replaced = $original->withCredentials($credentials)->withMeta(['account_id' => '15']);

        $this->assertTrue($original->credentials->isEmpty());
        $this->assertSame([], $original->meta);
        $this->assertSame('fixture-token-9f3a', $replaced->credentials->require('token'));
        $this->assertSame(['account_id' => '15'], $replaced->meta);
        $this->assertSame('15', $replaced->toArray()['meta']['account_id']);
    }
}
