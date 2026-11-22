<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Support;

use InvalidArgumentException;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Transaction;

final class Fingerprint
{
    private function __construct() {}

    public static function forTransaction(AccountRef $account, Transaction $transaction): string
    {
        if ($transaction->externalId !== null) {
            return self::hash('v1|id|'.$account->key().'|'.$transaction->externalId);
        }

        return self::hash(self::content($account, $transaction).'|'.$transaction->occurrence);
    }

    public static function matchKey(AccountRef $account, Transaction $transaction): string
    {
        return self::hash(implode('|', [
            'v1',
            'match',
            $account->key(),
            $transaction->bookedOn->toDateString(),
            (string) $transaction->amountMinor,
            $transaction->variableSymbol ?? '',
        ]));
    }

    /**
     * @param  list<Transaction>  $transactions
     * @return list<Transaction>
     */
    public static function assignOccurrences(array $transactions): array
    {
        if (! array_is_list($transactions)) {
            throw new InvalidArgumentException('Transactions must be a list.');
        }

        $seen = [];
        $assigned = [];

        foreach ($transactions as $transaction) {
            if (! $transaction instanceof Transaction) {
                throw new InvalidArgumentException('Transactions must be a list.');
            }

            if ($transaction->externalId !== null) {
                $assigned[] = $transaction->occurrence === 1 ? $transaction : $transaction->withOccurrence(1);

                continue;
            }

            $key = self::contentWithoutAccount($transaction);
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $assigned[] = $transaction->occurrence === $seen[$key]
                ? $transaction
                : $transaction->withOccurrence($seen[$key]);
        }

        return $assigned;
    }

    private static function content(AccountRef $account, Transaction $transaction): string
    {
        return implode('|', [
            'v1',
            'content',
            $account->key(),
            self::contentWithoutAccount($transaction),
        ]);
    }

    private static function contentWithoutAccount(Transaction $transaction): string
    {
        return implode('|', [
            $transaction->bookedOn->toDateString(),
            (string) $transaction->amountMinor,
            ($transaction->counterAccountNumber ?? '').'/'.($transaction->counterBankCode ?? ''),
            $transaction->variableSymbol ?? '',
            self::message($transaction->message),
        ]);
    }

    private static function message(?string $message): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($message ?? ''));

        return $collapsed ?? '';
    }

    private static function hash(string $value): string
    {
        return hash('sha256', $value);
    }
}
