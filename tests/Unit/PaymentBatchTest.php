<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Data\Payments\PaymentBatch;
use SloukaPetr\Bank\Data\Payments\PaymentMessage;
use SloukaPetr\Bank\Data\Payments\PaymentOrder;
use SloukaPetr\Bank\Data\Payments\PaymentSubmission;
use SloukaPetr\Bank\Enums\PaymentStatus;
use SloukaPetr\Bank\Enums\PaymentType;
use SloukaPetr\Bank\Exceptions\PaymentRejected;

final class PaymentBatchTest extends TestCase
{
    public function test_batch_array_omits_the_token_but_the_driver_can_still_read_it(): void
    {
        $token = 'fixture-token-9f3a';
        $from = AccountRef::fromAccountNumber('2000000018/2010', credentials: Credentials::of(['token' => $token]));
        $batch = new PaymentBatch($from, [$this->domestic(), $this->domestic(counterAccountNumber: '19-2000145399', counterBankCode: '0800')]);

        $this->assertSame($token, $batch->from->credentials->require('token'));
        $this->assertStringNotContainsString($token, (string) json_encode($batch->toArray(), JSON_THROW_ON_ERROR));
        $this->assertArrayNotHasKey('credentials', $batch->toArray()['from']);
    }

    public function test_batch_requires_an_order(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PaymentBatch(AccountRef::fromAccountNumber('2000000018/2010'), []);
    }

    public function test_rejection_keeps_the_bank_messages(): void
    {
        $message = new PaymentMessage('error', 'The bank rejected the batch.', orderIndex: 0, field: 'amountMinor', code: 'RJCT');
        $exception = new PaymentRejected([$message]);

        $this->assertSame([$message], $exception->messages);
        $this->assertStringNotContainsString('fixture-token-9f3a', $exception->getMessage());
    }

    public function test_submission_array_uses_the_status_value(): void
    {
        $submission = new PaymentSubmission(
            bankReference: 'batch-7',
            status: PaymentStatus::AwaitingAuthorization,
            messages: [new PaymentMessage('info', 'Waiting for a signature.')],
            orderReferences: [0 => 'order-1'],
        );

        $this->assertSame('awaiting_authorization', $submission->toArray()['status']);
        $this->assertSame('order-1', $submission->toArray()['orderReferences'][0]);
    }

    private function domestic(string $counterAccountNumber = '1000000005', string $counterBankCode = '0100'): PaymentOrder
    {
        return new PaymentOrder(
            type: PaymentType::Domestic,
            amountMinor: 150000,
            currency: 'CZK',
            requestedOn: CarbonImmutable::parse('2026-01-15', 'Europe/Prague'),
            counterAccountNumber: $counterAccountNumber,
            counterBankCode: $counterBankCode,
        );
    }
}
