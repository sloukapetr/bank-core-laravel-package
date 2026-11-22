<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Exceptions;

use SloukaPetr\Bank\Data\Payments\PaymentMessage;

final class InvalidPaymentOrder extends BankException
{
    public function __construct(public readonly PaymentMessage $paymentMessage)
    {
        parent::__construct($paymentMessage->message);
    }
}
