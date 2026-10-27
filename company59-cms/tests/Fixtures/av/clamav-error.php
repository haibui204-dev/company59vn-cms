<?php
// B-12 test fixture: simulates clamscan exit 2 (scanner error).
fwrite(STDERR, 'ERROR: Can not open the signature database.' . PHP_EOL);
exit(2);
