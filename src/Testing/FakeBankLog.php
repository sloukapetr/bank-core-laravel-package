<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Testing;

use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Payments\PaymentBatch;

/**
 * Calls recorded by a fake driver. Accounts and batches are stored without credentials.
 */
final class FakeBankLog
{
    /** @var list<array{driver: string, account: AccountRef}> */
    public array $fetches = [];

    /** @var list<array{driver: string, account: AccountRef}> */
    public array $verifications = [];

    /** @var list<array{driver: string, batch: PaymentBatch}> */
    public array $payments = [];

    public function addFetch(string $driver, AccountRef $account): void
    {
        $this->fetches[] = [
            'driver' => $driver,
            'account' => $account,
        ];
    }

    public function addVerification(string $driver, AccountRef $account): void
    {
        $this->verifications[] = [
            'driver' => $driver,
            'account' => $account,
        ];
    }

    public function addPayment(string $driver, PaymentBatch $batch): void
    {
        $this->payments[] = [
            'driver' => $driver,
            'batch' => $batch,
        ];
    }
}
