<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\Statement;

interface StatementParser
{
    public function format(): string;

    /**
     * Quick check of the start of the content. Must not throw.
     */
    public function supports(string $content): bool;

    /**
     * @return list<Statement>
     */
    public function parse(string $content): array;
}
