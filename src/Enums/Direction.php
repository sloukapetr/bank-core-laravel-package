<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum Direction: string
{
    case Credit = 'credit';
    case Debit = 'debit';
}
