<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use Carbon\CarbonImmutable;

final readonly class Balance
{
    public AccountRef $account;

    public CarbonImmutable $at;

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        AccountRef $account,
        public int $bookedMinor,
        public ?int $availableMinor,
        public string $currency,
        CarbonImmutable $at,
        public array $raw = [],
    ) {
        $this->account = $account->withCredentials(Credentials::none());
        $this->at = $at->setTimezone('Europe/Prague');
    }

    /**
     * @return array{account: array<string, mixed>, bookedMinor: int, availableMinor: ?int, currency: string, at: string, raw: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account->toArray(),
            'bookedMinor' => $this->bookedMinor,
            'availableMinor' => $this->availableMinor,
            'currency' => $this->currency,
            'at' => $this->at->toIso8601String(),
            'raw' => $this->raw,
        ];
    }
}
