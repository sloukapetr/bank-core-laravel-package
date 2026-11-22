<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Data\Statement;
use SloukaPetr\Bank\Data\Transaction;
use SloukaPetr\Bank\Enums\Direction;

final class StatementTest extends TestCase
{
    public function test_balance_accepts_opening_plus_credits_minus_debits(): void
    {
        $statement = $this->statement(closingMinor: 1300, debitsMinor: 200);

        $this->assertTrue($statement->isBalanced());
        $this->assertTrue($statement->transactionsMatchTotals());
        $this->assertSame(1, $statement->transactions[1]->occurrence);
        $this->assertSame(2, $statement->transactions[2]->occurrence);
    }

    public function test_balance_rejects_a_different_closing_amount(): void
    {
        $statement = $this->statement(closingMinor: 1299, debitsMinor: 200);

        $this->assertFalse($statement->isBalanced());
        $this->assertTrue($statement->transactionsMatchTotals());
    }

    public function test_totals_reject_movements_that_do_not_add_up(): void
    {
        $statement = $this->statement(closingMinor: 1400, debitsMinor: 100);

        $this->assertTrue($statement->isBalanced());
        $this->assertFalse($statement->transactionsMatchTotals());
    }

    public function test_statement_account_drops_credentials(): void
    {
        $token = 'fixture-token-9f3a';
        $statement = $this->statement(
            closingMinor: 1300,
            debitsMinor: 200,
            credentials: Credentials::of(['token' => $token]),
        );

        $this->assertTrue($statement->account->credentials->isEmpty());
        $this->assertStringNotContainsString($token, print_r($statement, true));
        $this->assertSame('2026-01-02', $statement->from->toDateString());
        $this->assertSame('00:00:00', $statement->from->toTimeString());
    }

    private function statement(int $closingMinor, int $debitsMinor, ?Credentials $credentials = null): Statement
    {
        return new Statement(
            number: '1',
            account: AccountRef::fromAccountNumber('19-2000145399/0800', credentials: $credentials),
            from: CarbonImmutable::parse('2026-01-01 23:30:00', 'UTC'),
            to: CarbonImmutable::parse('2026-01-31', 'Europe/Prague'),
            openingMinor: 1000,
            closingMinor: $closingMinor,
            creditsMinor: 500,
            debitsMinor: $debitsMinor,
            currency: 'CZK',
            transactions: [
                $this->movement(Direction::Credit, 500, 'incoming'),
                $this->movement(Direction::Debit, -100, 'fee'),
                $this->movement(Direction::Debit, -100, 'fee'),
            ],
            format: 'gpc',
            raw: ['sequence' => 1],
        );
    }

    private function movement(Direction $direction, int $amountMinor, string $message): Transaction
    {
        return new Transaction(
            externalId: null,
            bookedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            valueOn: null,
            amountMinor: $amountMinor,
            currency: 'CZK',
            direction: $direction,
            message: $message,
        );
    }
}
