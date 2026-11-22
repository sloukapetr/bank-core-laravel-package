<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data\Payments;

use InvalidArgumentException;

final readonly class PaymentMessage
{
    public function __construct(
        public string $level,
        public string $message,
        public ?int $orderIndex = null,
        public ?string $field = null,
        public ?string $code = null,
    ) {
        if (! in_array($level, ['error', 'warning', 'info'], true)) {
            throw new InvalidArgumentException('Payment message level must be error, warning, or info.');
        }
    }

    /**
     * @return array{level: string, message: string, orderIndex: ?int, field: ?string, code: ?string}
     */
    public function toArray(): array
    {
        return [
            'level' => $this->level,
            'message' => $this->message,
            'orderIndex' => $this->orderIndex,
            'field' => $this->field,
            'code' => $this->code,
        ];
    }
}
