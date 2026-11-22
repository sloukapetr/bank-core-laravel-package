<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum TransactionStatus: string
{
    case Booked = 'booked';
    case Pending = 'pending';
}
