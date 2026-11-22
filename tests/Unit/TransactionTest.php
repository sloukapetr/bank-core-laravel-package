<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\SkippedTransaction;
use SloukaPetr\Bank\Data\Transaction;
use SloukaPetr\Bank\Data\TransactionBatch;
use SloukaPetr\Bank\Enums\Direction;
use SloukaPetr\Bank\Enums\TransactionStatus;

final class TransactionTest extends TestCase
{
    public function test_credit_rejects_a_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->transaction(Direction::Credit, -100);
    }

    public function test_debit_rejects_a_positive_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->transaction(Direction::Debit, 100);
    }

    public function test_symbols_are_normalized_and_incoming_means_a_booked_credit(): void
    {
        $incoming = $this->transaction(Direction::Credit, 150000, variableSymbol: '0000123');
        $reversal = $this->transaction(Direction::Credit, 150000, isReversal: true);
        $pending = $this->transaction(Direction::Credit, 150000, status: TransactionStatus::Pending);

        $this->assertSame('123', $incoming->variableSymbol);
        $this->assertTrue($incoming->isIncoming());
        $this->assertFalse($reversal->isIncoming());
        $this->assertFalse($pending->isIncoming());
        $this->assertSame('2026-01-16', $incoming->bookedOn->toDateString());
        $this->assertSame('Europe/Prague', $incoming->bookedOn->timezoneName);
        $this->assertSame('00:00:00', $incoming->bookedOn->toTimeString());
    }

    public function test_with_occurrence_returns_a_copy(): void
    {
        $transaction = $this->transaction(Direction::Debit, -5000);
        $second = $transaction->withOccurrence(2);

        $this->assertSame(1, $transaction->occurrence);
        $this->assertSame(2, $second->occurrence);
        $this->assertSame(-5000, $second->amountMinor);
    }

    public function test_batch_holds_transactions_and_skipped_rows(): void
    {
        $transaction = $this->transaction(Direction::Debit, 0);
        $skipped = new SkippedTransaction('invalid_amount', ['row' => 4]);
        $batch = new TransactionBatch([$transaction], Cursor::empty(), [$skipped]);

        $this->assertSame([$transaction], $batch->transactions);
        $this->assertTrue($batch->cursor->isEmpty());
        $this->assertSame('invalid_amount', $batch->skipped[0]->reason);
        $this->assertFalse($transaction->isIncoming());
    }

    private function transaction(
        Direction $direction,
        int $amountMinor,
        ?string $variableSymbol = null,
        bool $isReversal = false,
        TransactionStatus $status = TransactionStatus::Booked,
    ): Transaction {
        return new Transaction(
            externalId: null,
            bookedOn: CarbonImmutable::parse('2026-01-15 23:30:00', 'UTC'),
            valueOn: null,
            amountMinor: $amountMinor,
            currency: 'CZK',
            direction: $direction,
            status: $status,
            isReversal: $isReversal,
            counterAccountNumber: '1000000005',
            counterBankCode: '0100',
            variableSymbol: $variableSymbol,
        );
    }
}
