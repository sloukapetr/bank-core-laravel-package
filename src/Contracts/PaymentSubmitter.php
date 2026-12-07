<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Contracts;

use SloukaPetr\Bank\Data\Payments\PaymentBatch;
use SloukaPetr\Bank\Data\Payments\PaymentSubmission;
use SloukaPetr\Bank\Exceptions\PaymentRejected;

interface PaymentSubmitter extends BankDriver
{
    /**
     * @throws PaymentRejected
     */
    public function submit(PaymentBatch $batch): PaymentSubmission;
}
