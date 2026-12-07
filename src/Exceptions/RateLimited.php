<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

final class RateLimited extends BankException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('The bank rate limit was reached. Retry after '.$retryAfterSeconds.' seconds.');
    }
}
