<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

final readonly class AccountInfo
{
    public AccountRef $account;

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        AccountRef $account,
        public ?string $name = null,
        public ?string $product = null,
        public ?string $bic = null,
        public array $raw = [],
    ) {
        $this->account = $account->withCredentials(Credentials::none());
    }

    /**
     * @return array{account: array<string, mixed>, name: ?string, product: ?string, bic: ?string, raw: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account->toArray(),
            'name' => $this->name,
            'product' => $this->product,
            'bic' => $this->bic,
            'raw' => $this->raw,
        ];
    }
}
