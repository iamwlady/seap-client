<?php
// Active tenders (CN/SCN) from the last N days on given CPV codes.
// php examples/notices.php 3 72000000 48000000
require __DIR__ . '/../autoload.php';

use Lvw\Seap\{SeapClient, Cpv, Normalizer};

$days = (int)($argv[1] ?? 3);
$codes = array_slice($argv, 2) ?: ['72000000'];

$found = 0; $all = 0;
foreach ((new SeapClient())->recentNotices($days) as $n) {
    $all++;
    if (!Cpv::matches($n['cpv'], $codes) || Normalizer::isExpired($n)) continue;
    $found++;
    printf("%s | %s | %s | %s RON | termen %s\n  %s\n",
        $n['notice_no'], mb_strimwidth($n['title'], 0, 80, '…'), $n['authority'],
        $n['value_ron'] !== null ? number_format($n['value_ron'], 0, ',', '.') : '–',
        $n['deadline'] ?? '–', $n['url']);
}
echo PHP_EOL, "$found active din $all anunțuri publicate în ultimele $days zile", PHP_EOL;
