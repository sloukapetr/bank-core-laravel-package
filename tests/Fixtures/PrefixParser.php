<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Fixtures;

use Carbon\CarbonImmutable;
use SloukaPetr\Bank\Contracts\StatementParser;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Statement;

final class PrefixParser implements StatementParser
{
    public function __construct(
        private readonly string $formatName,
        private readonly string $prefix,
    ) {}

    public function format(): string
    {
        return $this->formatName;
    }

    public function supports(string $content): bool
    {
        return str_starts_with($content, $this->prefix);
    }

    public function parse(string $content): array
    {
        return [
            new Statement(
                number: '1',
                account: AccountRef::fromAccountNumber('2000000018/2010'),
                from: CarbonImmutable::parse('2026-01-01', 'Europe/Prague'),
                to: CarbonImmutable::parse('2026-01-31', 'Europe/Prague'),
                openingMinor: 0,
                closingMinor: 0,
                creditsMinor: 0,
                debitsMinor: 0,
                currency: 'CZK',
                transactions: [],
                format: $this->formatName,
            ),
        ];
    }
}
