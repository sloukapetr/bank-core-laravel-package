<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\Transaction;
use SloukaPetr\Bank\Data\TransactionBatch;
use SloukaPetr\Bank\Enums\Direction;

final class FingerprintTest extends TestCase
{
    // formát v1, nesmí se změnit
    // v1|id|19-2000145399/0800|bank-tx-100
    private const string ID_FINGERPRINT = '54e4e4ebafecfda31cc6d670cd57ae249135b57cdc3df73d4324c4e8b508a4ef';

    // formát v1, nesmí se změnit
    // v1|content|19-2000145399/0800|2026-01-15|-150000|1000000005/0100|123|Platba nájem|1
    private const string CONTENT_FINGERPRINT = 'aebc5387b3f5c2e8f1157d6eef8d383ec245eb15556a716f43f1135ffd37268a';

    // formát v1, nesmí se změnit
    // v1|content|19-2000145399/0800|2026-01-15|-150000|1000000005/0100|123|Platba nájem|2
    private const string CONTENT_FINGERPRINT_OCCURRENCE_2 = 'f9fd9b8d266594875003409542111856ad392d69b952fdd2bbf01b05850a9bf7';

    // formát v1, nesmí se změnit
    // v1|match|19-2000145399/0800|2026-01-15|-150000|123
    private const string MATCH_KEY = '2c193d4bfa314b085a5c47661b8ff3a85b9aad06722300a2c27e2a489ff40d60';

    public function test_v1_fingerprints_match_the_frozen_snapshots(): void
    {
        $account = $this->account();
        $content = $this->contentTransaction();
        $identified = $this->identifiedTransaction();

        $this->assertSame(self::CONTENT_FINGERPRINT, $content->fingerprint($account));
        $this->assertSame(self::ID_FINGERPRINT, $identified->fingerprint($account));
        $this->assertSame(self::MATCH_KEY, $content->matchKey($account));
        $this->assertSame(self::MATCH_KEY, $identified->matchKey($account));
    }

    public function test_content_fingerprint_ignores_raw_type_and_counter_name(): void
    {
        $account = $this->account();
        $changed = $this->contentTransaction(
            counterName: 'Jiný název',
            type: 'card',
            raw: ['source' => 'api'],
        );

        $this->assertSame(self::CONTENT_FINGERPRINT, $changed->fingerprint($account));
    }

    public function test_id_fingerprint_ignores_amount_and_date(): void
    {
        $account = $this->account();
        $moved = new Transaction(
            externalId: 'bank-tx-100',
            bookedOn: CarbonImmutable::parse('2026-02-01', 'Europe/Prague'),
            valueOn: null,
            amountMinor: -1,
            currency: 'CZK',
            direction: Direction::Debit,
            message: 'něco jiného',
        );

        $this->assertSame(self::ID_FINGERPRINT, $moved->fingerprint($account));
    }

    public function test_duplicate_rows_without_an_id_get_stable_occurrences(): void
    {
        $account = $this->account();
        $batch = new TransactionBatch([
            $this->contentTransaction(),
            $this->identifiedTransaction(occurrence: 4),
            $this->contentTransaction(),
        ], Cursor::empty());
        $again = new TransactionBatch($batch->transactions, Cursor::empty());

        $this->assertSame(1, $batch->transactions[0]->occurrence);
        $this->assertSame(1, $batch->transactions[1]->occurrence);
        $this->assertSame(2, $batch->transactions[2]->occurrence);
        $this->assertSame(self::CONTENT_FINGERPRINT, $batch->transactions[0]->fingerprint($account));
        $this->assertSame(self::ID_FINGERPRINT, $batch->transactions[1]->fingerprint($account));
        $this->assertSame(self::CONTENT_FINGERPRINT_OCCURRENCE_2, $batch->transactions[2]->fingerprint($account));
        $this->assertSame(
            $batch->transactions[0]->fingerprint($account),
            $again->transactions[0]->fingerprint($account),
        );
        $this->assertSame(
            $batch->transactions[2]->fingerprint($account),
            $again->transactions[2]->fingerprint($account),
        );
    }

    public function test_message_whitespace_is_collapsed_and_case_stays(): void
    {
        $account = $this->account();
        $broken = $this->contentTransaction(message: "Platba\nnájem");
        $lower = $this->contentTransaction(message: 'platba nájem');

        $this->assertSame(self::CONTENT_FINGERPRINT, $broken->fingerprint($account));
        $this->assertNotSame(self::CONTENT_FINGERPRINT, $lower->fingerprint($account));
    }

    private function account(): AccountRef
    {
        return AccountRef::fromAccountNumber('19-2000145399/0800');
    }

    private function contentTransaction(
        ?string $counterName = 'Karel',
        ?string $type = 'domestic',
        array $raw = ['id' => 1],
        string $message = '  Platba   nájem  ',
    ): Transaction {
        return new Transaction(
            externalId: null,
            bookedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            valueOn: null,
            amountMinor: -150000,
            currency: 'CZK',
            direction: Direction::Debit,
            counterAccountNumber: '1000000005',
            counterBankCode: '0100',
            counterName: $counterName,
            variableSymbol: '0000123',
            message: $message,
            type: $type,
            raw: $raw,
        );
    }

    private function identifiedTransaction(int $occurrence = 1): Transaction
    {
        return new Transaction(
            externalId: 'bank-tx-100',
            bookedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            valueOn: null,
            amountMinor: -150000,
            currency: 'CZK',
            direction: Direction::Debit,
            counterAccountNumber: '1000000005',
            counterBankCode: '0100',
            variableSymbol: '0000123',
            message: 'Platba nájem',
            occurrence: $occurrence,
        );
    }
}
