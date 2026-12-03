<?php
// Advertising notices (anunțuri publicitare) for one day, filtered by CPV.
// php examples/adv.php 2026-12-02 45000000
require __DIR__ . '/../autoload.php';

use Lvw\Seap\{SeapClient, Cpv};

$day = $argv[1] ?? date('Y-m-d');
$codes = array_slice($argv, 2);

$all = 0; $found = 0;
foreach ((new SeapClient())->advNotices($day) as $n) {
    $all++;
    if ($codes && !Cpv::matches($n['cpv'], $codes)) continue;
    $found++;
    printf("%s | %s | %s | termen %s\n  %s\n", $n['notice_no'],
        mb_strimwidth($n['title'], 0, 80, '…'), $n['adv_type'], $n['deadline'] ?? '–', $n['url']);
}
echo PHP_EOL, "$found din $all anunțuri publicitare pe $day", PHP_EOL;
