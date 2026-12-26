<?php

namespace App\Support;

/** Bangladesh mobile numbers in one form: 01712345678, +880 1712-345678 and ০১৭১২৩৪৫৬৭৮ are the same. */
class BangladeshPhone
{
    /** The number as 01XXXXXXXXX, or null when it is empty, incomplete or not a mobile number. */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', strtr((string) $phone, array_combine(
            ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9),
        )));

        return preg_match('/^(?:(?:00)?880?|0)?(1[3-9]\d{8})$/', $digits, $parts) ? '0'.$parts[1] : null;
    }

    /** For lists: 017*****678. */
    public static function mask(?string $phone): ?string
    {
        return $phone === null ? null : substr($phone, 0, 3).str_repeat('*', max(0, strlen($phone) - 6)).substr($phone, -3);
    }
}
