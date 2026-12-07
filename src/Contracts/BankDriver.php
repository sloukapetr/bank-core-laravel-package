<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Enums\Capability;

interface BankDriver
{
    public function name(): string;

    /**
     * @return list<Capability>
     */
    public function capabilities(): array;

    public function supports(Capability $capability): bool;

    /**
     * Verify access and return the account filled with the real number, bank code, IBAN, currency, and bank meta.
     */
    public function verify(AccountRef $account): AccountRef;
}
