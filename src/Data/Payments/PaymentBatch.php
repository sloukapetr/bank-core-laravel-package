<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data\Payments;

use InvalidArgumentException;
use SloukaPetr\Bank\Data\AccountRef;

final readonly class PaymentBatch
{
    /**
     * One debtor account pays every order. An order does not carry its own debtor account.
     *
     * @param  list<PaymentOrder>  $orders
     */
    public function __construct(
        public AccountRef $from,
        public array $orders,
        public ?string $ownReference = null,
    ) {
        if ($orders === [] || ! array_is_list($orders)) {
            throw new InvalidArgumentException('Payment batch must contain at least one order.');
        }

        foreach ($orders as $order) {
            if (! $order instanceof PaymentOrder) {
                throw new InvalidArgumentException('Payment batch must contain payment orders.');
            }
        }
    }

    /**
     * @return array{from: array<string, mixed>, orders: list<array<string, mixed>>, ownReference: ?string}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toArray(),
            'orders' => array_map(fn (PaymentOrder $order): array => $order->toArray(), $this->orders),
            'ownReference' => $this->ownReference,
        ];
    }
}
