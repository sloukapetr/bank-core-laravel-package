<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data\Payments;

use InvalidArgumentException;
use SloukaPetr\Bank\Enums\PaymentStatus;

final readonly class PaymentSubmission
{
    /**
     * @param  list<PaymentMessage>  $messages
     * @param  array<int, string>  $orderReferences
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?string $bankReference,
        public PaymentStatus $status,
        public array $messages = [],
        public array $orderReferences = [],
        public array $raw = [],
    ) {
        if (! array_is_list($messages)) {
            throw new InvalidArgumentException('Payment messages must be a list.');
        }

        foreach ($messages as $message) {
            if (! $message instanceof PaymentMessage) {
                throw new InvalidArgumentException('Payment messages must be a list.');
            }
        }

        foreach ($orderReferences as $index => $reference) {
            if (! is_int($index) || ! is_string($reference)) {
                throw new InvalidArgumentException('Order references must map an order index to a bank id.');
            }
        }
    }

    /**
     * @return array{bankReference: ?string, status: string, messages: list<array<string, mixed>>, orderReferences: array<int, string>, raw: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'bankReference' => $this->bankReference,
            'status' => $this->status->value,
            'messages' => array_map(fn (PaymentMessage $message): array => $message->toArray(), $this->messages),
            'orderReferences' => $this->orderReferences,
            'raw' => $this->raw,
        ];
    }
}
