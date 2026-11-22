<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SloukaPetr\Bank\Support\Fingerprint;

final readonly class Statement
{
    public AccountRef $account;

    public CarbonImmutable $from;

    public CarbonImmutable $to;

    /** @var list<Transaction> */
    public array $transactions;

    /**
     * @param  list<Transaction>  $transactions
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?string $number,
        AccountRef $account,
        CarbonImmutable $from,
        CarbonImmutable $to,
        public int $openingMinor,
        public int $closingMinor,
        public int $creditsMinor,
        public int $debitsMinor,
        public string $currency,
        array $transactions,
        public string $format,
        public array $raw = [],
    ) {
        if (! array_is_list($transactions)) {
            throw new InvalidArgumentException('Transactions must be a list.');
        }

        foreach ($transactions as $transaction) {
            if (! $transaction instanceof Transaction) {
                throw new InvalidArgumentException('Transactions must be a list.');
            }
        }

        $this->account = $account->withCredentials(Credentials::none());
        $this->from = self::date($from);
        $this->to = self::date($to);
        $this->transactions = Fingerprint::assignOccurrences($transactions);
    }

    public function isBalanced(): bool
    {
        return $this->openingMinor + $this->creditsMinor - $this->debitsMinor === $this->closingMinor;
    }

    public function transactionsMatchTotals(): bool
    {
        $credits = 0;
        $debits = 0;

        foreach ($this->transactions as $transaction) {
            if ($transaction->amountMinor > 0) {
                $credits += $transaction->amountMinor;
            } elseif ($transaction->amountMinor < 0) {
                $debits += $transaction->amountMinor;
            }
        }

        return $credits === $this->creditsMinor && $debits === -$this->debitsMinor;
    }

    private static function date(CarbonImmutable $value): CarbonImmutable
    {
        return $value->setTimezone('Europe/Prague')->startOfDay();
    }
}
