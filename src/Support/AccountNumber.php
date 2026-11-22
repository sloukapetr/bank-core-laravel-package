<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Support;

use InvalidArgumentException;

final readonly class AccountNumber
{
    /** @var list<int> */
    private const array PREFIX_WEIGHTS = [10, 5, 8, 4, 2, 1];

    /** @var list<int> */
    private const array NUMBER_WEIGHTS = [6, 3, 7, 9, 10, 5, 8, 4, 2, 1];

    private function __construct(
        public ?string $prefix,
        public string $number,
        public string $bankCode,
    ) {}

    public static function parse(string $formatted): self
    {
        $compact = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', trim($formatted)) ?? '';

        if (! preg_match('/^(?:(\d{1,6})-)?(\d{2,10})\/(\d{4})$/', $compact, $matches)) {
            throw new InvalidArgumentException('Account number format is invalid.');
        }

        $prefix = ltrim($matches[1] ?? '', '0');
        $number = ltrim($matches[2], '0');

        return new self(
            prefix: $prefix === '' ? null : $prefix,
            number: $number === '' ? '0' : $number,
            bankCode: $matches[3],
        );
    }

    public function format(bool $withBankCode = true): string
    {
        $account = $this->prefix === null ? $this->number : $this->prefix.'-'.$this->number;

        if (! $withBankCode) {
            return $account;
        }

        return $account.'/'.$this->bankCode;
    }

    public function isValid(): bool
    {
        if ($this->prefix !== null && ! self::mod11($this->prefix, self::PREFIX_WEIGHTS)) {
            return false;
        }

        return self::mod11($this->number, self::NUMBER_WEIGHTS);
    }

    public function toIban(): string
    {
        return Iban::fromCzech($this)->value;
    }

    /**
     * @param  list<int>  $weights
     */
    private static function mod11(string $digits, array $weights): bool
    {
        if (! ctype_digit($digits) || strlen($digits) > count($weights)) {
            return false;
        }

        $digits = str_pad($digits, count($weights), '0', STR_PAD_LEFT);
        $sum = 0;

        foreach ($weights as $index => $weight) {
            $sum += (int) $digits[$index] * $weight;
        }

        return $sum % 11 === 0;
    }
}
