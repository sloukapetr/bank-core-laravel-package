<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Balance;

interface BalanceSource extends BankDriver
{
    public function balance(AccountRef $account): Balance;
}
