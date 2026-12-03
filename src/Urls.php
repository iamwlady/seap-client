<?php
declare(strict_types=1);

namespace Lvw\Seap;

/** Public e-licitatie.ro pages (work without an account). */
final class Urls
{
    /** CN and SCN use different routes; older notices are on v1. */
    public static function notice(array $n): string
    {
        $type = str_starts_with((string)$n['notice_no'], 'SCN') ? 'simplified-notice' : 'c-notice';
        $ver = ((int)($n['version'] ?? 2)) === 1 ? 'v1' : 'v2';
        return "https://e-licitatie.ro/pub/notices/$type/$ver/view/" . (int)$n['id'];
    }

    public static function adv(array $n): string
    {
        return 'https://e-licitatie.ro/pub/notices/adv-notices/view/' . (int)$n['id'];
    }
}
