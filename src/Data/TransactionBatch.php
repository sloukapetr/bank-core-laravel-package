<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use InvalidArgumentException;
use SloukaPetr\Bank\Support\Fingerprint;

final readonly class TransactionBatch
{
    /** @var list<Transaction> */
    public array $transactions;

    /**
     * @param  list<Transaction>  $transactions
     * @param  list<SkippedTransaction>  $skipped
     */
    public function __construct(
        array $transactions,
        public Cursor $cursor,
        public array $skipped = [],
    ) {
        self::assertList($transactions, Transaction::class, 'transactions');
        self::assertList($skipped, SkippedTransaction::class, 'skipped transactions');

        $this->transactions = Fingerprint::assignOccurrences($transactions);
    }

    /**
     * @param  list<mixed>  $items
     * @param  class-string  $class
     */
    private static function assertList(array $items, string $class, string $name): void
    {
        if (! array_is_list($items)) {
            throw new InvalidArgumentException('Expected a list of '.$name.'.');
        }

        foreach ($items as $item) {
            if (! $item instanceof $class) {
                throw new InvalidArgumentException('Expected a list of '.$name.'.');
            }
        }
    }
}
