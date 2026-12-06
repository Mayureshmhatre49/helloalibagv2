<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An Indian phone number, as typed by a person: an optional +91 / 91 / 0
 * prefix, with spaces, dashes, dots or brackets allowed between digits.
 *
 * Mobiles must come down to 10 digits starting 6-9. Landlines (STD code +
 * number, 10-11 digits starting 0) are accepted only when $allowLandline is
 * set — never for WhatsApp, which needs a mobile number to build a working
 * wa.me link.
 *
 * Use normalize() to get the stored form: a bare 10-digit mobile, or the
 * 0-prefixed landline/trunk form.
 */
class IndianPhone implements ValidationRule
{
    public function __construct(protected bool $allowLandline = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_int($value)) {
            $fail('Please enter a valid Indian phone number.');
            return;
        }

        if (self::normalize((string) $value, $this->allowLandline) === null) {
            $fail($this->allowLandline
                ? 'Please enter a valid Indian phone number — a 10-digit mobile (e.g. 98200 12345) or a landline with its STD code (e.g. 02141 222333).'
                : 'Please enter a valid 10-digit Indian mobile number (e.g. 98200 12345).');
        }
    }

    /**
     * Validation rules for a listing's phone/WhatsApp field. A value the owner
     * left untouched is accepted as-is, so listings saved before this rule
     * existed (odd formats, two numbers in one field) can still be edited
     * without first having to fix a number nobody asked them to change.
     */
    public static function rulesFor(mixed $submitted, ?string $current, bool $allowLandline = false): array
    {
        if ($current !== null && $current !== '' && $submitted === $current) {
            return ['nullable', 'string'];
        }

        return ['nullable', new self($allowLandline)];
    }

    /**
     * The value to store for an already-validated field: normalised when it
     * was changed, untouched when it equals what's stored.
     */
    public static function normalizeInput(?string $submitted, ?string $current, bool $allowLandline = false): ?string
    {
        if ($submitted === null || $submitted === '' || $submitted === $current) {
            return $submitted;
        }

        return self::normalize($submitted, $allowLandline);
    }

    /**
     * Returns the normalised number, or null when it isn't a valid Indian
     * number of the allowed kind.
     */
    public static function normalize(?string $value, bool $allowLandline = false): ?string
    {
        if ($value === null) {
            return null;
        }

        $compact = preg_replace('/[\s\-().]/', '', $value);
        if (!preg_match('/^\+?\d+$/', $compact)) {
            return null;
        }

        $hasPlus = str_starts_with($compact, '+');
        $digits = ltrim($compact, '+');

        // +91 / 91 country code followed by a 10-digit national number.
        if ($hasPlus || (strlen($digits) === 12 && str_starts_with($digits, '91'))) {
            if (!str_starts_with($digits, '91') || strlen($digits) !== 12) {
                return null;
            }
            $national = substr($digits, 2);
            if (preg_match('/^[6-9]\d{9}$/', $national)) {
                return $national;
            }

            return ($allowLandline && preg_match('/^[1-5]\d{9}$/', $national)) ? '0' . $national : null;
        }

        if (preg_match('/^[6-9]\d{9}$/', $digits)) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            // For a phone line keep the 0-prefixed form: "0" + 10 digits dials
            // correctly within India whether it is a mobile or an STD landline
            // (e.g. 080… Bengaluru), so there's no need to guess which.
            if ($allowLandline && preg_match('/^0[1-9]\d{8,9}$/', $digits)) {
                return $digits;
            }

            // WhatsApp: only a trunk-prefixed mobile ("0" + 10 digits 6-9).
            if (preg_match('/^0([6-9]\d{9})$/', $digits, $m)) {
                return $m[1];
            }
        }

        return null;
    }
}
