<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum ChargeBearer: string
{
    case Our = 'our';
    case Ben = 'ben';
    case Sha = 'sha';
}
