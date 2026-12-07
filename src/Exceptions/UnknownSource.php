<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

final class UnknownSource extends BankException
{
    public function __construct(public readonly string $driver)
    {
        parent::__construct('Bank driver ['.$driver.'] is not registered.');
    }
}
