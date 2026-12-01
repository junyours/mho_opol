<?php

namespace App\Support;


class BlindIndex
{
    /**
     * Hash a free-text value (names, etc.). Case- and punctuation-insensitive,
     * so "O'Brien" and "o brien" produce the same digest.
     */
    public static function hash(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = self::normalize($value);

        return $normalized === '' ? null : self::digest($normalized);
    }

    /**
     * Hash a phone-like value by its digits only, so "0917 555 0123",
     * "0917-555-0123" and "+639175550123" are not three different patients.
     */
    public static function hashDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return $digits === '' ? null : self::digest($digits);
    }

    /**
     * Reduce a value to the canonical form that gets hashed. Queries must be
     * normalised through this same method or they will never match.
     */
    public static function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    private static function digest(string $normalized): string
    {
        return hash_hmac('sha256', $normalized, self::key());
    }

    private static function key(): string
    {
        $key = (string) config('app.pii_index_key');

        if ($key === '') {
            throw new \RuntimeException(
                'PII_INDEX_KEY is not configured. Blind indexes need a stable key.'
            );
        }

        return $key;
    }
}
