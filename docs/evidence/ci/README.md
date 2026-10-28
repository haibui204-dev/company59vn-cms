# GitHub Actions run 40629300216

- Branch: `release/b-hardening-12.70.1`
- Commit: `607d8ac7b8349e4f2a77ef65dfc4462753c22ee9`
- Workflow: CI
- Conclusion: **success**
- Run: https://github.com/haibui204-dev/company59vn-cms/actions/runs/40629300216

| Job | Result |
|---|---|
| Composer audit gate (blocking) | success |
| PHP syntax (changed files) | success |
| Tests (SQLite, PHP 8.3) | **589 passed / 4,488 assertions** |
| Tests (MySQL 8, PHP 8.3) | **588 passed, 1 skipped, 0 failed / 4,481 assertions** |
| Static analysis (advisory) | success (placeholder) |

The MySQL 8 skip is the SQLite-only scratch restore-drill test; MySQL uses the
`mysqldump` backup path. The CI run also exercised `mysqldump` through the
backup tests.

Raw metadata: [`run-40629300216.json`](run-40629300216.json),
[`run-40629300216.txt`](run-40629300216.txt).
