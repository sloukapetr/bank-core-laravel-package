<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\AccountInfo;
use SloukaPetr\Bank\Data\Credentials;

interface AccountDirectory extends BankDriver
{
    /**
     * @return list<AccountInfo>
     */
    public function accounts(Credentials $credentials): array;
}
