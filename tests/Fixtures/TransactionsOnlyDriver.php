<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Fixtures;

use SloukaPetr\Bank\Contracts\TransactionSource;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\TransactionBatch;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Support\Capabilities;

final class TransactionsOnlyDriver implements TransactionSource
{
    public function __construct(private readonly string $driverName) {}

    public function name(): string
    {
        return $this->driverName;
    }

    public function capabilities(): array
    {
        return Capabilities::fromInterfaces($this);
    }

    public function supports(Capability $capability): bool
    {
        return in_array($capability, $this->capabilities(), true);
    }

    public function verify(AccountRef $account): AccountRef
    {
        return $account;
    }

    public function fetch(AccountRef $account, ?Cursor $cursor = null): TransactionBatch
    {
        return new TransactionBatch([], Cursor::empty());
    }
}
