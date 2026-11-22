<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum PaymentPriority: string
{
    case Standard = 'standard';
    case Express = 'express';
    case Instant = 'instant';
}
