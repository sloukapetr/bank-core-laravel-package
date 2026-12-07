<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Support;

use SloukaPetr\Bank\Contracts\AccountDirectory;
use SloukaPetr\Bank\Contracts\BalanceSource;
use SloukaPetr\Bank\Contracts\BankDriver;
use SloukaPetr\Bank\Contracts\PaymentStatusSource;
use SloukaPetr\Bank\Contracts\PaymentSubmitter;
use SloukaPetr\Bank\Contracts\StatementSource;
use SloukaPetr\Bank\Contracts\TransactionSource;
use SloukaPetr\Bank\Enums\Capability;

final class Capabilities
{
    private function __construct() {}

    /**
     * @return list<Capability>
     */
    public static function fromInterfaces(BankDriver $driver): array
    {
        $capabilities = [];

        if ($driver instanceof TransactionSource) {
            $capabilities[] = Capability::Transactions;
        }

        if ($driver instanceof StatementSource) {
            $capabilities[] = Capability::Statements;
        }

        if ($driver instanceof BalanceSource) {
            $capabilities[] = Capability::Balances;
        }

        if ($driver instanceof AccountDirectory) {
            $capabilities[] = Capability::Accounts;
        }

        if ($driver instanceof PaymentSubmitter) {
            $capabilities[] = Capability::Payments;
        }

        if ($driver instanceof PaymentStatusSource) {
            $capabilities[] = Capability::PaymentStatus;
        }

        return $capabilities;
    }
}
