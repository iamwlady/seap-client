<?php
declare(strict_types=1);

namespace Lvw\Seap;

/** CPV helpers. A general code also covers its sub-codes: 72000000 → every 72xxxxxx. */
final class Cpv
{
    /** "72260000-5 Servicii..." → "72260000" */
    public static function digits(string $cpv): string
    {
        return (string)preg_replace('/\D/', '', explode('-', explode(' ', trim($cpv))[0])[0]);
    }

    /** Hierarchy prefix: 72000000-5 → "72", 72260000 → "7226". */
    public static function prefix(string $code): string
    {
        $digits = self::digits($code);
        $p = rtrim($digits, '0');
        return $p === '' ? $digits : $p;
    }

    /** Does the notice's CPV fall under one of the given codes? */
    public static function matches(string $noticeCpv, array $codes): bool
    {
        $d = self::digits($noticeCpv);
        foreach ($codes as $c) {
            if (str_starts_with($d, self::prefix((string)$c))) return true;
        }
        return false;
    }
}
