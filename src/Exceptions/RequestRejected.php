<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

final class RequestRejected extends BankException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('The bank rejected the request ['.$reason.'].');
    }
}
