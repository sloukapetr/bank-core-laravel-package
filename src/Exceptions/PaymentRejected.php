<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

use InvalidArgumentException;
use SloukaPetr\Bank\Data\Payments\PaymentMessage;

final class PaymentRejected extends BankException
{
    /**
     * @param  list<PaymentMessage>  $messages
     */
    public function __construct(public readonly array $messages)
    {
        if (! array_is_list($messages)) {
            throw new InvalidArgumentException('Payment rejection messages must be a list.');
        }

        $lines = [];

        foreach ($messages as $message) {
            if (! $message instanceof PaymentMessage) {
                throw new InvalidArgumentException('Payment rejection messages must be a list.');
            }

            $lines[] = $message->message;
        }

        parent::__construct($lines === [] ? 'The bank rejected the payment batch.' : implode(' ', $lines));
    }
}
