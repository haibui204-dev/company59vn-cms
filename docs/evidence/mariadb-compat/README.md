# MariaDB evidence notes

The final green runs are:

- `full-suite-mariadb-final-3.txt` — **588 passed, 1 skipped, 0 failed / 4,481 assertions**.
- `../release-freeze/full-suite-final.txt` — SQLite **589 passed / 4,493 assertions**.

Intermediate files are retained for transparency:

- `full-suite-mariadb-final-2.txt` — **1 failed**, caused by running the SQLite and
  MariaDB suites concurrently; both write/delete the same `storage/app/private`
  CV fixtures. `final-3` is the isolated rerun.
- `full-suite-mariadb-seeded.txt` / `-fixed.txt` — earlier portability iterations
  before the composite-key and MFA-width fixes.
- `../release-freeze/full-suite-final-323843b-plus.txt` — SQLite run with two
  gallery-test failures while evaluating a stricter image fallback; galleries
  were deliberately kept on `safe_media_url()` (historical behavior) and the
  final run is green.

The one skip is intentional: the SQLite scratch restore-drill test is skipped on
MySQL/MariaDB; those engines use the `mysqldump` restore path.

`company59_production_clean.sql` was imported into MariaDB 10.4.32 after adding
the missing `VARCHAR` lengths: **88 tables, 0 errors** (`sql-baseline-import.txt`).
MySQL 8 import remains **NOT RUN**.
