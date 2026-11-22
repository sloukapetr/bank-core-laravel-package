<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Support;

final readonly class Iban
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = self::normalize($value);
    }

    public static function normalize(string $value): string
    {
        $compact = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', trim($value)) ?? '';

        return strtoupper($compact);
    }

    public static function isValid(string $value): bool
    {
        $iban = self::normalize($value);
        $length = strlen($iban);

        if ($length < 15 || $length > 34 || preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]+$/', $iban) !== 1) {
            return false;
        }

        if (str_starts_with($iban, 'CZ') && $length !== 24) {
            return false;
        }

        return self::mod97(self::numeric(substr($iban, 4).substr($iban, 0, 4))) === 1;
    }

    public static function fromCzech(AccountNumber $account): self
    {
        $bban = $account->bankCode
            .str_pad($account->prefix ?? '', 6, '0', STR_PAD_LEFT)
            .str_pad($account->number, 10, '0', STR_PAD_LEFT);
        $check = 98 - self::mod97($bban.'123500');

        return new self(sprintf('CZ%02d%s', $check, $bban));
    }

    public function toCzech(): ?AccountNumber
    {
        $iban = self::normalize($this->value);

        if (! str_starts_with($iban, 'CZ') || strlen($iban) !== 24 || ! self::isValid($iban)) {
            return null;
        }

        $prefix = ltrim(substr($iban, 8, 6), '0');
        $number = ltrim(substr($iban, 14, 10), '0');

        if ($number === '') {
            return null;
        }

        $formatted = ($prefix === '' ? '' : $prefix.'-').$number.'/'.substr($iban, 4, 4);

        return AccountNumber::parse($formatted);
    }

    private static function numeric(string $value): string
    {
        $numeric = '';
        $length = strlen($value);

        for ($index = 0; $index < $length; $index++) {
            $character = $value[$index];
            $numeric .= ctype_digit($character) ? $character : (string) (ord($character) - 55);
        }

        return $numeric;
    }

    private static function mod97(string $numeric): int
    {
        $remainder = 0;
        $length = strlen($numeric);

        for ($index = 0; $index < $length; $index++) {
            $remainder = ($remainder * 10 + (int) $numeric[$index]) % 97;
        }

        return $remainder;
    }
}
