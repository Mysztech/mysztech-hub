<?php

namespace App;

class Helper
{
    public const LICENSE_KEY_PATTERN = '/^[A-Z0-9]{5}(?:-[A-Z0-9]{5}){3}$/';

    public static function GenerateLicenseKey($length = 4, $parts = 4)
    {
        $key = [];
        for ($i = 0; $i < $parts; $i++) {
            $key[] = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, $length));
        }

        return implode('-', $key);
    }

    /**
     * Canonicalize text received from a form or a barcode scanner.
     *
     * Barcode scanners commonly append a newline after the decoded value, so
     * leading and trailing whitespace must not become part of the lookup key.
     */
    public static function normalizeLicenseKey(mixed $licenseKey): string
    {
        if (! is_string($licenseKey)) {
            return '';
        }

        return strtoupper(trim($licenseKey));
    }

    public static function isValidLicenseKey(mixed $licenseKey): bool
    {
        return preg_match(self::LICENSE_KEY_PATTERN, self::normalizeLicenseKey($licenseKey)) === 1;
    }
}
