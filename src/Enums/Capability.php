<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum Capability: string
{
    case Transactions = 'transactions';
    case Statements = 'statements';
    case Balances = 'balances';
    case Accounts = 'accounts';
    case Payments = 'payments';
    case PaymentStatus = 'payment_status';
}
