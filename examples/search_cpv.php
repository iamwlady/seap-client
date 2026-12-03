<?php
// php examples/search_cpv.php software
require __DIR__ . '/../autoload.php';

$q = $argv[1] ?? 'software';
foreach ((new Lvw\Seap\SeapClient())->searchCpv($q) as $c) {
    echo $c['code'], '  ', $c['name'], PHP_EOL;
}
