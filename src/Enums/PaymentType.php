<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum PaymentType: string
{
    case Domestic = 'domestic';
    case Sepa = 'sepa';
    case Foreign = 'foreign';
}
