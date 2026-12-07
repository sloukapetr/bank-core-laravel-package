<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

final class InvalidStatement extends BankException
{
    public function __construct(
        string $message,
        public readonly ?int $statementLine = null,
        public readonly ?string $path = null,
    ) {
        parent::__construct($message);
    }
}
