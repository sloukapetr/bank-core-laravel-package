<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Statement;

interface StatementSource extends BankDriver
{
    public function statement(AccountRef $account, int $year, int $number): Statement;

    /**
     * @return array{year: int, number: int}|null
     */
    public function lastStatement(AccountRef $account): ?array;
}
