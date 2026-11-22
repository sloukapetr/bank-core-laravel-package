<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data\Payments;

use Carbon\CarbonImmutable;
use SloukaPetr\Bank\Enums\ChargeBearer;
use SloukaPetr\Bank\Enums\PaymentPriority;
use SloukaPetr\Bank\Enums\PaymentType;
use SloukaPetr\Bank\Exceptions\InvalidPaymentOrder;
use SloukaPetr\Bank\Support\Iban;
use SloukaPetr\Bank\Support\Symbols;

final readonly class PaymentOrder
{
    public CarbonImmutable $requestedOn;

    public string $currency;

    public ?string $counterAccountNumber;

    public ?string $counterBankCode;

    public ?string $counterIban;

    public ?string $bic;

    public ?string $variableSymbol;

    public ?string $constantSymbol;

    public ?string $specificSymbol;

    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public PaymentType $type,
        public int $amountMinor,
        string $currency,
        CarbonImmutable $requestedOn,
        ?string $counterAccountNumber = null,
        ?string $counterBankCode = null,
        ?string $counterIban = null,
        ?string $bic = null,
        public ?string $counterName = null,
        public ?string $counterStreet = null,
        public ?string $counterCity = null,
        public ?string $counterCountry = null,
        ?string $variableSymbol = null,
        ?string $constantSymbol = null,
        ?string $specificSymbol = null,
        public ?string $message = null,
        public ?string $comment = null,
        public ?string $ownReference = null,
        public PaymentPriority $priority = PaymentPriority::Standard,
        public ?ChargeBearer $chargeBearer = null,
        public ?string $paymentReason = null,
        public array $extra = [],
    ) {
        $this->requestedOn = $requestedOn->setTimezone('Europe/Prague')->startOfDay();
        $this->currency = strtoupper($currency);
        $this->counterAccountNumber = self::blankToNull($counterAccountNumber);
        $this->counterBankCode = self::blankToNull($counterBankCode);
        $this->counterIban = self::iban($counterIban);
        $this->bic = self::blankToNull($bic);
        $this->variableSymbol = Symbols::normalize($variableSymbol);
        $this->constantSymbol = Symbols::normalize($constantSymbol);
        $this->specificSymbol = Symbols::normalize($specificSymbol);

        $this->assertGeneral();

        match ($this->type) {
            PaymentType::Domestic => $this->assertDomestic(),
            PaymentType::Sepa => $this->assertSepa(),
            PaymentType::Foreign => $this->assertForeign(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'priority' => $this->priority->value,
            'amountMinor' => $this->amountMinor,
            'currency' => $this->currency,
            'requestedOn' => $this->requestedOn->toDateString(),
            'counterAccountNumber' => $this->counterAccountNumber,
            'counterBankCode' => $this->counterBankCode,
            'counterIban' => $this->counterIban,
            'bic' => $this->bic,
            'counterName' => $this->counterName,
            'counterStreet' => $this->counterStreet,
            'counterCity' => $this->counterCity,
            'counterCountry' => $this->counterCountry,
            'variableSymbol' => $this->variableSymbol,
            'constantSymbol' => $this->constantSymbol,
            'specificSymbol' => $this->specificSymbol,
            'message' => $this->message,
            'comment' => $this->comment,
            'ownReference' => $this->ownReference,
            'chargeBearer' => $this->chargeBearer?->value,
            'paymentReason' => $this->paymentReason,
            'extra' => $this->extra,
        ];
    }

    private function assertGeneral(): void
    {
        if ($this->amountMinor <= 0) {
            throw self::invalid('amountMinor', 'Amount must be greater than zero.');
        }

        if ($this->ownReference !== null && mb_strlen($this->ownReference) > 35) {
            throw self::invalid('ownReference', 'Own reference must be at most 35 characters.');
        }
    }

    private function assertDomestic(): void
    {
        if ($this->counterAccountNumber === null) {
            throw self::invalid('counterAccountNumber', 'Domestic payment requires an account number.');
        }

        if ($this->counterBankCode === null) {
            throw self::invalid('counterBankCode', 'Domestic payment requires a bank code.');
        }
    }

    private function assertSepa(): void
    {
        if ($this->currency !== 'EUR') {
            throw self::invalid('currency', 'SEPA payment currency must be EUR.');
        }

        if ($this->counterIban === null) {
            throw self::invalid('counterIban', 'SEPA payment requires an IBAN.');
        }
    }

    private function assertForeign(): void
    {
        if (trim($this->counterName ?? '') === '') {
            throw self::invalid('counterName', 'Foreign payment requires the recipient name.');
        }

        if ($this->counterIban !== null) {
            return;
        }

        if ($this->counterAccountNumber === null) {
            throw self::invalid('counterIban', 'Foreign payment requires an IBAN, or an account number and a BIC.');
        }

        if ($this->bic === null) {
            throw self::invalid('bic', 'Foreign payment requires a BIC when it has no IBAN.');
        }
    }

    private static function invalid(string $field, string $reason): InvalidPaymentOrder
    {
        return new InvalidPaymentOrder(new PaymentMessage(
            level: 'error',
            message: $reason,
            field: $field,
        ));
    }

    private static function blankToNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function iban(?string $value): ?string
    {
        $value = self::blankToNull($value);

        return $value === null ? null : Iban::normalize($value);
    }
}
