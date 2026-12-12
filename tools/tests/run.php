<?php
// Runs every tools/tests/test-*.php file against the local site and database, then removes
// everything the tests created.
//   php tools/tests/run.php [base-url] [filter]
//   php tools/tests/run.php http://localhost/lawyer-frontend/ analytics
require __DIR__ . '/lib.php';

$filter = $argv[2] ?? '';
$files = glob(__DIR__ . '/test-*.php');
sort($files);
foreach ($files as $file) {
    if ($filter !== '' && stripos(basename($file), $filter) === false) {
        continue;
    }
    echo "\n== " . basename($file) . " ==";
    try {
        require $file;
    } catch (Throwable $ex) {
        t_ok(false, basename($file) . ' crashed: ' . $ex->getMessage() . ' (' . basename($ex->getFile()) . ':' . $ex->getLine() . ')');
    }
}
t_finish();
