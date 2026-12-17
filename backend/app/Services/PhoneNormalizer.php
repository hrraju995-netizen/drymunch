<?php

namespace App\Services;

class PhoneNormalizer
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($raw));
        if (!$digits) {
            return null;
        }

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            return '+' . $digits;
        }

        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '+88' . $digits;
        }

        if (str_starts_with($digits, '1') && strlen($digits) === 10) {
            return '+880' . $digits;
        }

        return '+' . $digits;
    }

    public static function isValidBangladeshMobile(?string $normalized): bool
    {
        if (!$normalized) {
            return false;
        }

        return (bool) preg_match('/^\+8801[3-9]\d{8}$/', $normalized);
    }
}
