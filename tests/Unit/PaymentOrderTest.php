<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\Payments\PaymentOrder;
use SloukaPetr\Bank\Enums\ChargeBearer;
use SloukaPetr\Bank\Enums\PaymentPriority;
use SloukaPetr\Bank\Enums\PaymentType;
use SloukaPetr\Bank\Exceptions\InvalidPaymentOrder;

final class PaymentOrderTest extends TestCase
{
    public function test_domestic_sepa_and_foreign_orders_pass(): void
    {
        $domestic = $this->domestic(variableSymbol: '0000123', ownReference: str_repeat('a', 35));
        $sepa = $this->sepa();
        $foreign = $this->foreign();
        $foreignAccount = new PaymentOrder(
            type: PaymentType::Foreign,
            amountMinor: 250000,
            currency: 'usd',
            requestedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            counterAccountNumber: '1000000005',
            bic: 'GIBACZPX',
            counterName: 'Ada',
        );

        $this->assertSame('123', $domestic->variableSymbol);
        $this->assertSame(str_repeat('a', 35), $domestic->ownReference);
        $this->assertSame('2026-01-15', $domestic->requestedOn->toDateString());
        $this->assertSame('EUR', $sepa->currency);
        $this->assertSame('CZ6508000000192000145399', $sepa->counterIban);
        $this->assertSame('USD', $foreignAccount->currency);
        $this->assertNull($foreign->bic);
        $this->assertSame('sha', $foreign->toArray()['chargeBearer']);
    }

    public function test_domestic_payment_requires_a_bank_code(): void
    {
        $exception = $this->rejection(fn (): PaymentOrder => $this->domestic(counterBankCode: null));

        $this->assertSame('counterBankCode', $exception->paymentMessage->field);
    }

    public function test_amount_must_be_positive(): void
    {
        $exception = $this->rejection(fn (): PaymentOrder => $this->domestic(amountMinor: -1));

        $this->assertSame('amountMinor', $exception->paymentMessage->field);
    }

    public function test_sepa_currency_must_be_eur(): void
    {
        $exception = $this->rejection(fn (): PaymentOrder => $this->sepa(currency: 'CZK'));

        $this->assertSame('currency', $exception->paymentMessage->field);
    }

    public function test_own_reference_is_limited_to_35_characters(): void
    {
        $exception = $this->rejection(fn (): PaymentOrder => $this->domestic(ownReference: str_repeat('a', 36)));

        $this->assertSame('ownReference', $exception->paymentMessage->field);
        $this->assertStringNotContainsString(str_repeat('a', 36), $exception->getMessage());
    }

    public function test_due_date_is_a_prague_calendar_day(): void
    {
        $order = $this->domestic(requestedOn: CarbonImmutable::parse('2026-01-15 23:30:00', 'UTC'));

        $this->assertSame('2026-01-16', $order->requestedOn->toDateString());
        $this->assertSame('00:00:00', $order->requestedOn->toTimeString());
    }

    private function rejection(callable $create): InvalidPaymentOrder
    {
        try {
            $create();
        } catch (InvalidPaymentOrder $exception) {
            return $exception;
        }

        $this->fail('Expected an invalid payment order.');
    }

    private function domestic(
        ?string $counterBankCode = '0100',
        int $amountMinor = 150000,
        ?string $ownReference = null,
        ?string $variableSymbol = null,
        ?CarbonImmutable $requestedOn = null,
    ): PaymentOrder {
        return new PaymentOrder(
            type: PaymentType::Domestic,
            amountMinor: $amountMinor,
            currency: 'CZK',
            requestedOn: $requestedOn ?? CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            counterAccountNumber: '1000000005',
            counterBankCode: $counterBankCode,
            variableSymbol: $variableSymbol,
            ownReference: $ownReference,
            priority: PaymentPriority::Standard,
        );
    }

    private function sepa(string $currency = 'EUR'): PaymentOrder
    {
        return new PaymentOrder(
            type: PaymentType::Sepa,
            amountMinor: 1000,
            currency: $currency,
            requestedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            counterIban: 'CZ65 0800 0000 1920 0014 5399',
        );
    }

    private function foreign(): PaymentOrder
    {
        return new PaymentOrder(
            type: PaymentType::Foreign,
            amountMinor: 250000,
            currency: 'USD',
            requestedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            counterIban: 'DE89370400440532013000',
            counterName: 'Ada',
            chargeBearer: ChargeBearer::Sha,
        );
    }
}
