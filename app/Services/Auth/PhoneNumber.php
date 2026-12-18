<?php

namespace App\Services\Auth;

use InvalidArgumentException;

class PhoneNumber
{
    /**
     * Normalize a Cambodian phone number to E.164 format (+855XXXXXXXX or +855XXXXXXXXX).
     */
    public static function normalize(string $phone): string
    {
        $cleaned = preg_replace('/[\s\-]+/', '', trim($phone));

        if (! is_string($cleaned) || $cleaned === '') {
            throw new InvalidArgumentException('Phone number is required.');
        }

        if (preg_match('/^\+855([1-9][0-9]{7,8})$/', $cleaned, $matches) === 1) {
            return '+855'.$matches[1];
        }

        if (preg_match('/^0([1-9][0-9]{7,8})$/', $cleaned, $matches) === 1) {
            return '+855'.$matches[1];
        }

        if (preg_match('/^([1-9][0-9]{7,8})$/', $cleaned, $matches) === 1) {
            return '+855'.$matches[1];
        }

        throw new InvalidArgumentException('Invalid Cambodian phone number format.');
    }

    /**
     * Attempt to normalize a Cambodian phone number, returning null when invalid.
     */
    public static function tryNormalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        try {
            return self::normalize($phone);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
