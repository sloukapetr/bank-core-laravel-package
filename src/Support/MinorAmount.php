<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Support;

use SloukaPetr\Bank\Exceptions\InvalidAmount;

final class MinorAmount
{
    private function __construct() {}

    public static function fromDecimal(string $value): int
    {
        $compact = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', trim($value)) ?? '';

        if ($compact === '' || $compact === '+' || $compact === '-') {
            throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
        }

        $negative = str_starts_with($compact, '-');

        if ($negative || str_starts_with($compact, '+')) {
            $compact = substr($compact, 1);
        }

        [$major, $fraction] = self::parts($compact);
        $minorDigits = ltrim($major, '0').str_pad($fraction, 2, '0');
        $normalized = ltrim($minorDigits, '0');

        if ($normalized === '') {
            return 0;
        }

        if (strlen($normalized) > strlen((string) PHP_INT_MAX) || (string) (int) $normalized !== $normalized) {
            throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
        }

        $minor = (int) $normalized;

        return $negative ? -$minor : $minor;
    }

    public static function toDecimal(int $minor): string
    {
        $negative = $minor < 0;
        $absolute = $negative ? substr((string) $minor, 1) : (string) $minor;
        $absolute = str_pad($absolute, 3, '0', STR_PAD_LEFT);

        return ($negative ? '-' : '').substr($absolute, 0, -2).'.'.substr($absolute, -2);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function parts(string $digits): array
    {
        $dot = strrpos($digits, '.');
        $comma = strrpos($digits, ',');

        if ($dot !== false && $comma !== false) {
            $position = max($dot, $comma);
            $fraction = substr($digits, $position + 1);
            $major = self::stripThousands(substr($digits, 0, $position), $digits[$position] === '.' ? ',' : '.');

            if (strlen($fraction) < 1 || strlen($fraction) > 2 || ! ctype_digit($fraction)) {
                throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
            }

            return [$major, $fraction];
        }

        $separator = $dot !== false ? '.' : ($comma !== false ? ',' : null);

        if ($separator === null) {
            if (! ctype_digit($digits)) {
                throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
            }

            return [$digits, ''];
        }

        $pieces = explode($separator, $digits);

        if (count($pieces) === 2) {
            [$major, $fraction] = $pieces;

            if ($major === '' || ! ctype_digit($major) || ! ctype_digit($fraction) || strlen($fraction) > 2) {
                throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
            }

            return [$major, $fraction];
        }

        self::assertGroups($pieces);

        return [implode('', $pieces), ''];
    }

    private static function stripThousands(string $major, string $separator): string
    {
        if (! str_contains($major, $separator)) {
            if ($major === '' || ! ctype_digit($major)) {
                throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
            }

            return $major;
        }

        if (str_contains($major, $separator === '.' ? ',' : '.')) {
            throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
        }

        $pieces = explode($separator, $major);
        self::assertGroups($pieces);

        return implode('', $pieces);
    }

    /**
     * @param  list<string>  $pieces
     */
    private static function assertGroups(array $pieces): void
    {
        foreach ($pieces as $index => $piece) {
            $length = strlen($piece);
            $valid = $index === 0 ? ($length >= 1 && $length <= 3) : $length === 3;

            if (! $valid || ! ctype_digit($piece)) {
                throw new InvalidAmount('Amount must be a decimal number with at most 2 decimal places.');
            }
        }
    }
}
