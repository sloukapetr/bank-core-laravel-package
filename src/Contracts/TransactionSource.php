<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\TransactionBatch;
use SloukaPetr\Bank\Exceptions\BankException;

interface TransactionSource extends BankDriver
{
    /**
     * @throws BankException
     */
    public function fetch(AccountRef $account, ?Cursor $cursor = null): TransactionBatch;
}
