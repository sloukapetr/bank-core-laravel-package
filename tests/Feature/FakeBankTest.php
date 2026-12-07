<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Feature;

use Carbon\CarbonImmutable;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use ReflectionObject;
use SloukaPetr\Bank\Data\AccountInfo;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Balance;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\Payments\PaymentBatch;
use SloukaPetr\Bank\Data\Payments\PaymentMessage;
use SloukaPetr\Bank\Data\Payments\PaymentOrder;
use SloukaPetr\Bank\Data\Payments\PaymentSubmission;
use SloukaPetr\Bank\Data\Statement;
use SloukaPetr\Bank\Data\Transaction;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Enums\Direction;
use SloukaPetr\Bank\Enums\PaymentStatus;
use SloukaPetr\Bank\Enums\PaymentType;
use SloukaPetr\Bank\Exceptions\AuthenticationFailed;
use SloukaPetr\Bank\Exceptions\PaymentRejected;
use SloukaPetr\Bank\Exceptions\UnsupportedCapability;
use SloukaPetr\Bank\Facades\Bank;
use SloukaPetr\Bank\Testing\FakeBankDriver;
use SloukaPetr\Bank\Tests\Fixtures\PrefixParser;
use SloukaPetr\Bank\Tests\TestCase;
use UnitEnum;

final class FakeBankTest extends TestCase
{
    public function test_a_transaction_list_can_be_fetched_and_asserted(): void
    {
        $movement = $this->movement();

        Bank::fake(['fio' => [$movement]]);

        $batch = Bank::source('fio')->fetch($this->account());

        $this->assertSame($movement, $batch->transactions[0]);
        Bank::assertFetched('fio');
        Bank::assertNoPaymentsSubmitted();

        try {
            Bank::assertNothingFetched();
            $this->fail('Expected the empty-fetch assertion to fail.');
        } catch (AssertionFailedError $exception) {
            $this->assertStringContainsString('fio', $exception->getMessage());
        }
    }

    public function test_payments_can_be_accepted_and_rejected(): void
    {
        $accepted = FakeBankDriver::make()->acceptPayments();
        Bank::fake(['fio' => $accepted]);

        $submission = Bank::payments('fio')->submit($this->batch());

        $this->assertSame(PaymentStatus::AwaitingAuthorization, $submission->status);
        Bank::assertPaymentsSubmitted('fio', fn (PaymentBatch $batch): bool => count($batch->orders) === 2);

        $messages = [new PaymentMessage('error', 'No money', code: 'AM04')];
        Bank::fake([
            'fio' => FakeBankDriver::make()->rejectPayments($messages),
        ]);

        try {
            Bank::payments('fio')->submit($this->batch());
            $this->fail('Expected the batch to be rejected.');
        } catch (PaymentRejected $exception) {
            $this->assertSame($messages, $exception->messages);
        }
    }

    public function test_a_limited_fake_refuses_payments(): void
    {
        $driver = FakeBankDriver::make();
        $driver->capabilities(Capability::Transactions);

        Bank::fake(['fio' => $driver]);

        $this->assertFalse(Bank::supports('fio', Capability::Payments));
        $this->assertSame([Capability::Transactions], Bank::driver('fio')->capabilities());

        try {
            Bank::payments('fio');
            $this->fail('Expected payments to be unsupported.');
        } catch (UnsupportedCapability $exception) {
            $this->assertSame('fio', $exception->driver);
            $this->assertSame(Capability::Payments, $exception->capability);
        }
    }

    public function test_fail_with_is_thrown_on_the_next_call(): void
    {
        $failure = new AuthenticationFailed('Token is inactive.');

        Bank::fake([
            'fio' => FakeBankDriver::make()->failWith($failure),
        ]);

        try {
            Bank::source('fio')->fetch($this->account());
            $this->fail('Expected authentication to fail.');
        } catch (AuthenticationFailed $exception) {
            $this->assertSame($failure, $exception);
        }
    }

    public function test_recorded_calls_do_not_keep_credentials(): void
    {
        $token = 'fio-live-token-do-not-store';
        $account = AccountRef::fromAccountNumber('2000000018/2010', credentials: Credentials::of([
            'token' => $token,
        ]));

        Bank::fake([
            'fio' => FakeBankDriver::make()->acceptPayments(PaymentStatus::Executed),
        ]);

        Bank::source('fio')->fetch($account);
        Bank::driver('fio')->verify($account);
        $submission = Bank::payments('fio')->submit(new PaymentBatch($account, [$this->order(), $this->order()]));

        $this->assertSame(PaymentStatus::Executed, $submission->status);
        Bank::assertFetched('fio', function (AccountRef $recorded) use ($token): bool {
            $this->assertNull($recorded->credentials->get('token'));
            $this->assertStringNotContainsString($token, (string) json_encode($recorded->toArray(), JSON_THROW_ON_ERROR));

            return $recorded->key() === '2000000018/2010';
        });
        Bank::assertVerified('fio');

        $this->assertSecretIsAbsent(Bank::recordedLog(), $token);
    }

    public function test_configured_reads_return_the_fake_data(): void
    {
        $verified = AccountRef::fromAccountNumber('2000000018/2010');
        $info = new AccountInfo($verified, name: 'Provoz');
        $balance = new Balance(
            account: $verified,
            bookedMinor: 1000,
            availableMinor: 900,
            currency: 'CZK',
            at: CarbonImmutable::parse('2026-12-07 10:00:00', 'Europe/Prague'),
        );
        $statement = new Statement(
            number: '12',
            account: $verified,
            from: CarbonImmutable::parse('2026-12-01', 'Europe/Prague'),
            to: CarbonImmutable::parse('2026-12-31', 'Europe/Prague'),
            openingMinor: 0,
            closingMinor: 0,
            creditsMinor: 0,
            debitsMinor: 0,
            currency: 'CZK',
            transactions: [],
            format: 'json',
        );
        $cursor = Cursor::fromArray(['from' => '2026-12-01']);
        $submission = new PaymentSubmission(bankReference: 'batch-1', status: PaymentStatus::Authorized);

        Bank::fake([
            'fio' => FakeBankDriver::make()
                ->withAccount($verified)
                ->withAccounts([$info])
                ->withBalance($balance)
                ->withStatement($statement)
                ->cursorAfterFetch($cursor),
        ]);

        $driver = Bank::driver('fio');

        $this->assertSame('fio', $driver->name());
        $this->assertTrue($driver->verify($this->account())->sameAccountAs($verified));
        $this->assertSame($cursor->toArray(), $driver->fetch($this->account())->cursor->toArray());
        $this->assertSame($statement, $driver->statement($this->account(), 2026, 12));
        $this->assertNull($driver->lastStatement($this->account()));
        $this->assertSame($balance, $driver->balance($this->account()));
        $this->assertSame([$info], $driver->accounts(Credentials::none()));
        $this->assertSame($submission, $driver->paymentStatus($this->account(), $submission));
    }

    public function test_assertions_require_a_fake_and_parsers_stay_registered(): void
    {
        foreach (['assertFetched', 'assertVerified', 'assertPaymentsSubmitted'] as $method) {
            try {
                Bank::{$method}('fio');
                $this->fail('Expected an assertion without a fake to fail.');
            } catch (LogicException $exception) {
                $this->assertStringContainsString('Bank::fake()', $exception->getMessage());
            }
        }

        foreach (['assertNoPaymentsSubmitted', 'assertNothingFetched'] as $method) {
            try {
                Bank::{$method}();
                $this->fail('Expected an assertion without a fake to fail.');
            } catch (LogicException $exception) {
                $this->assertStringContainsString('Bank::fake()', $exception->getMessage());
            }
        }

        Bank::parsers()->register(new PrefixParser('gpc', 'GPC:'));
        Bank::fake();

        $this->assertCount(1, Bank::parse('GPC:statement'));
    }

    private function movement(): Transaction
    {
        return new Transaction(
            externalId: '1001',
            bookedOn: CarbonImmutable::parse('2026-12-01', 'Europe/Prague'),
            valueOn: null,
            amountMinor: 15000,
            currency: 'CZK',
            direction: Direction::Credit,
        );
    }

    private function account(): AccountRef
    {
        return AccountRef::fromAccountNumber('2000000018/2010');
    }

    private function order(): PaymentOrder
    {
        return new PaymentOrder(
            type: PaymentType::Domestic,
            amountMinor: 15000,
            currency: 'CZK',
            requestedOn: CarbonImmutable::parse('2026-12-07', 'Europe/Prague'),
            counterAccountNumber: '1000000005',
            counterBankCode: '0100',
        );
    }

    private function batch(): PaymentBatch
    {
        return new PaymentBatch($this->account(), [$this->order(), $this->order()]);
    }

    private function assertSecretIsAbsent(mixed $value, string $secret): void
    {
        if ($value instanceof Credentials) {
            $this->assertNull($value->get('token'));
            $this->assertNotSame($secret, $value->get('token'));

            return;
        }

        if (is_string($value)) {
            $this->assertStringNotContainsString($secret, $value);

            return;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $this->assertSecretIsAbsent($item, $secret);
            }

            return;
        }

        if (! is_object($value) || $value instanceof UnitEnum || $value instanceof \DateTimeInterface) {
            return;
        }

        $reflection = new ReflectionObject($value);

        foreach ($reflection->getProperties() as $property) {
            if ($property->isStatic() || ! $property->isInitialized($value)) {
                continue;
            }

            $this->assertSecretIsAbsent($property->getValue($value), $secret);
        }
    }
}
