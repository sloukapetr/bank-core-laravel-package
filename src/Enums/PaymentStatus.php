<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Enums;

enum PaymentStatus: string
{
    case AwaitingAuthorization = 'awaiting_authorization';
    case AcceptedWithWarnings = 'accepted_with_warnings';
    case Authorized = 'authorized';
    case Executed = 'executed';
    case Rejected = 'rejected';
    case Unknown = 'unknown';
}
