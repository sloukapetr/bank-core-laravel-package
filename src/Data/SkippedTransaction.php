<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

final readonly class SkippedTransaction
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $reason,
        public array $raw = [],
    ) {}
}
