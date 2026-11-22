<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SloukaPetr\Bank\Enums\Direction;
use SloukaPetr\Bank\Enums\TransactionStatus;
use SloukaPetr\Bank\Support\Fingerprint;
use SloukaPetr\Bank\Support\Symbols;

final readonly class Transaction
{
    public CarbonImmutable $bookedOn;

    public ?CarbonImmutable $valueOn;

    public ?string $variableSymbol;

    public ?string $constantSymbol;

    public ?string $specificSymbol;

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?string $externalId,
        CarbonImmutable $bookedOn,
        ?CarbonImmutable $valueOn,
        public int $amountMinor,
        public string $currency,
        public Direction $direction,
        public TransactionStatus $status = TransactionStatus::Booked,
        public bool $isReversal = false,
        public ?string $counterAccountNumber = null,
        public ?string $counterBankCode = null,
        public ?string $counterIban = null,
        public ?string $counterName = null,
        ?string $variableSymbol = null,
        ?string $constantSymbol = null,
        ?string $specificSymbol = null,
        public ?string $message = null,
        public ?string $type = null,
        public array $raw = [],
        public int $occurrence = 1,
    ) {
        $this->bookedOn = self::date($bookedOn);
        $this->valueOn = $valueOn === null ? null : self::date($valueOn);
        $this->variableSymbol = Symbols::normalize($variableSymbol);
        $this->constantSymbol = Symbols::normalize($constantSymbol);
        $this->specificSymbol = Symbols::normalize($specificSymbol);

        if ($occurrence < 1) {
            throw new InvalidArgumentException('Transaction occurrence must be at least 1.');
        }

        $signMatches = match ($direction) {
            Direction::Credit => $amountMinor >= 0,
            Direction::Debit => $amountMinor <= 0,
        };

        if (! $signMatches) {
            throw new InvalidArgumentException('Transaction direction does not match the amount sign.');
        }
    }

    public function fingerprint(AccountRef $account): string
    {
        return Fingerprint::forTransaction($account, $this);
    }

    public function matchKey(AccountRef $account): string
    {
        return Fingerprint::matchKey($account, $this);
    }

    public function isIncoming(): bool
    {
        return $this->direction === Direction::Credit
            && $this->status === TransactionStatus::Booked
            && ! $this->isReversal;
    }

    public function withOccurrence(int $occurrence): self
    {
        return new self(
            externalId: $this->externalId,
            bookedOn: $this->bookedOn,
            valueOn: $this->valueOn,
            amountMinor: $this->amountMinor,
            currency: $this->currency,
            direction: $this->direction,
            status: $this->status,
            isReversal: $this->isReversal,
            counterAccountNumber: $this->counterAccountNumber,
            counterBankCode: $this->counterBankCode,
            counterIban: $this->counterIban,
            counterName: $this->counterName,
            variableSymbol: $this->variableSymbol,
            constantSymbol: $this->constantSymbol,
            specificSymbol: $this->specificSymbol,
            message: $this->message,
            type: $this->type,
            raw: $this->raw,
            occurrence: $occurrence,
        );
    }

    private static function date(CarbonImmutable $value): CarbonImmutable
    {
        return $value->setTimezone('Europe/Prague')->startOfDay();
    }
}
