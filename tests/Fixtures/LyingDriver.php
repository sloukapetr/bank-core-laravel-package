<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Fixtures;

use SloukaPetr\Bank\Contracts\TransactionSource;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\TransactionBatch;
use SloukaPetr\Bank\Enums\Capability;

final class LyingDriver implements TransactionSource
{
    public function name(): string
    {
        return 'lying';
    }

    public function capabilities(): array
    {
        return [Capability::Transactions, Capability::Payments];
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
