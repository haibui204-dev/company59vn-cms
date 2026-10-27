<?php
// B-12 test fixture: simulates clamscan exit 1 (infected).
$file = $argv[count($argv) - 1] ?? 'unknown';
echo $file . ': Eicar-Test-Signature FOUND' . PHP_EOL;
exit(1);
