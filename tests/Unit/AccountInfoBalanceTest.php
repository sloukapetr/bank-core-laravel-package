<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\AccountInfo;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Balance;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Enums\PaymentStatus;

final class AccountInfoBalanceTest extends TestCase
{
    public function test_account_info_and_balance_drop_credentials(): void
    {
        $token = 'fixture-token-9f3a';
        $account = AccountRef::fromAccountNumber('2000000018/2010', credentials: Credentials::of(['token' => $token]), meta: ['account_id' => '15']);
        $info = new AccountInfo($account, name: 'Provoz', product: 'current', bic: 'GIBACZPX');
        $balance = new Balance(
            account: $account,
            bookedMinor: -1250,
            availableMinor: 5000,
            currency: 'CZK',
            at: CarbonImmutable::parse('2026-01-15 23:30:00', 'UTC'),
        );

        $this->assertTrue($info->account->credentials->isEmpty());
        $this->assertSame('15', $info->account->meta['account_id']);
        $this->assertTrue($balance->account->credentials->isEmpty());
        $this->assertSame(-1250, $balance->bookedMinor);
        $this->assertSame('2026-01-16T00:30:00+01:00', $balance->toArray()['at']);
        $this->assertStringNotContainsString($token, (string) json_encode($info->toArray(), JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($token, (string) json_encode($balance->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_capability_and_payment_status_values(): void
    {
        $this->assertSame('payments', Capability::Payments->value);
        $this->assertSame('payment_status', Capability::PaymentStatus->value);
        $this->assertSame('awaiting_authorization', PaymentStatus::AwaitingAuthorization->value);
    }
}
