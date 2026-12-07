<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

use SloukaPetr\Bank\Enums\Capability;

final class UnsupportedCapability extends BankException
{
    public function __construct(
        public readonly string $driver,
        public readonly Capability $capability,
    ) {
        parent::__construct('Driver ['.$driver.'] does not support ['.$capability->value.'].');
    }
}
