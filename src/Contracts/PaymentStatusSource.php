<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Payments\PaymentSubmission;

interface PaymentStatusSource extends BankDriver
{
    public function paymentStatus(AccountRef $account, PaymentSubmission $submission): PaymentSubmission;
}
