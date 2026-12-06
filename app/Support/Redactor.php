<?php

namespace App\Support;

/**
 * Blanks out personal details people sometimes type into a chat before it is
 * saved: email addresses and phone-like numbers (10+ digits, e.g. mobiles,
 * Aadhaar). Prices and short numbers are left alone.
 */
class Redactor
{
    public static function redact(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email removed]', $text);

        return preg_replace_callback('/\+?\d[\d\s\-().]{6,}\d/', function ($m) {
            return strlen(preg_replace('/\D/', '', $m[0])) >= 10 ? '[number removed]' : $m[0];
        }, $text);
    }
}
