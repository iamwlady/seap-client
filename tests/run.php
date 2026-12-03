<?php
// Offline tests: php tests/run.php
require __DIR__ . '/../autoload.php';

use Lvw\Seap\{Cpv, Normalizer, Urls};

$fail = 0;
function check(string $name, $got, $want): void {
    global $fail;
    if ($got === $want) { echo "ok   $name\n"; return; }
    $fail++; echo "FAIL $name: got ", var_export($got, true), ", want ", var_export($want, true), "\n";
}

check('prefix general', Cpv::prefix('72000000-5'), '72');
check('prefix specific', Cpv::prefix('72260000'), '7226');
check('digits with name', Cpv::digits('45233140-2 Lucrari de drumuri (Rev.2)'), '45233140');
check('matches sub-code', Cpv::matches('72260000-5 Servicii', ['72000000-5']), true);
check('no match', Cpv::matches('45233140-2', ['72000000']), false);
check('norm text', Normalizer::text('Lucrări de REABILITARE, Școală'), 'lucrari de reabilitare scoala');

$n = Normalizer::notice(['cNoticeId' => 123, 'noticeNo' => 'SCN1234567', 'cpvCodeAndName' => '72000000-5 IT',
    'sysNoticeVersionId' => 2, 'minTenderReceiptDeadline' => '2000-01-01T10:00:00']);
check('scn url', $n['url'], 'https://e-licitatie.ro/pub/notices/simplified-notice/v2/view/123');
check('expired', Normalizer::isExpired($n), true);
check('cn v1 url', Urls::notice(['id' => 9, 'notice_no' => 'CN100', 'version' => 1]),
    'https://e-licitatie.ro/pub/notices/c-notice/v1/view/9');

$a = Normalizer::adv(['advNoticeId' => 77, 'contractingAuthority' => '4267117 PRIMARIA X', 'cpvCode' => '30192000-1']);
check('adv authority without CIF', $a['authority'], 'PRIMARIA X');
check('adv url', $a['url'], 'https://e-licitatie.ro/pub/notices/adv-notices/view/77');

exit($fail ? 1 : 0);
