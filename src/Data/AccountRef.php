<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use InvalidArgumentException;
use SloukaPetr\Bank\Support\AccountNumber;
use SloukaPetr\Bank\Support\Iban;

final readonly class AccountRef
{
    /**
     * @param  array<string, scalar|null>  $meta
     */
    public function __construct(
        public ?string $accountNumber,
        public ?string $bankCode,
        public ?string $iban,
        public string $currency = 'CZK',
        public Credentials $credentials = new Credentials([]),
        public array $meta = [],
    ) {
        foreach ($meta as $key => $value) {
            if (! is_string($key) || $key === '' || (! is_scalar($value) && $value !== null)) {
                throw new InvalidArgumentException('Account meta must be a map of scalar values.');
            }
        }
    }

    /**
     * @param  array<string, scalar|null>  $meta
     */
    public static function fromAccountNumber(
        string $formatted,
        string $currency = 'CZK',
        ?Credentials $credentials = null,
        array $meta = [],
    ): self {
        $account = AccountNumber::parse($formatted);

        return new self(
            accountNumber: $account->format(withBankCode: false),
            bankCode: $account->bankCode,
            iban: $account->toIban(),
            currency: $currency,
            credentials: $credentials ?? Credentials::none(),
            meta: $meta,
        );
    }

    public function key(): string
    {
        if ($this->accountNumber !== null && $this->accountNumber !== '' && $this->bankCode !== null && $this->bankCode !== '') {
            return $this->accountNumber.'/'.$this->bankCode;
        }

        if ($this->iban !== null && $this->iban !== '') {
            return Iban::normalize($this->iban);
        }

        throw new InvalidArgumentException('Account reference has no account number or IBAN.');
    }

    public function withCredentials(Credentials $credentials): self
    {
        return new self(
            $this->accountNumber,
            $this->bankCode,
            $this->iban,
            $this->currency,
            $credentials,
            $this->meta,
        );
    }

    /**
     * @param  array<string, scalar|null>  $meta
     */
    public function withMeta(array $meta): self
    {
        return new self(
            $this->accountNumber,
            $this->bankCode,
            $this->iban,
            $this->currency,
            $this->credentials,
            $meta,
        );
    }

    public function sameAccountAs(self $other): bool
    {
        foreach ($this->identities() as $identity) {
            if (in_array($identity, $other->identities(), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{accountNumber: ?string, bankCode: ?string, iban: ?string, currency: string, meta: array<string, scalar|null>}
     */
    public function toArray(): array
    {
        return [
            'accountNumber' => $this->accountNumber,
            'bankCode' => $this->bankCode,
            'iban' => $this->iban,
            'currency' => $this->currency,
            'meta' => $this->meta,
        ];
    }

    /**
     * @return list<string>
     */
    private function identities(): array
    {
        $identities = [];

        if ($this->accountNumber !== null && $this->accountNumber !== '' && $this->bankCode !== null && $this->bankCode !== '') {
            $identities[] = $this->accountNumber.'/'.$this->bankCode;
        }

        if ($this->iban === null || $this->iban === '') {
            return $identities;
        }

        $iban = Iban::normalize($this->iban);
        $identities[] = $iban;
        $czech = (new Iban($iban))->toCzech();

        if ($czech !== null) {
            $identities[] = $czech->format();
        }

        return array_values(array_unique($identities));
    }
}
