<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Support;

final class Symbols
{
    private function __construct() {}

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '' || strlen($digits) > 10) {
            return null;
        }

        $digits = ltrim($digits, '0');

        return $digits === '' ? null : $digits;
    }
}
