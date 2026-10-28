# B-06 MySQL-family restore drill — 2026-10-28

**Engine:** MariaDB 10.4.32 (local)
**Backup source:** seeded `company59_ci_mariadb` (demo data, not owner data)
**Scratch target:** `company59_restore_drill` (dedicated empty database)
**Archive:** encrypted `openssl-aes-256-ctr-hmac-sha256`, 64.73 KB, 92 tables
**Result:** **RESTORE DRILL PASSED**

| Check | Status |
|---|---|
| Archive / SHA-256 sidecar | PASS |
| Authenticity (encrypted envelope + HMAC) | PASS |
| Extraction / path traversal | PASS |
| Manifest / checksums / file groups | PASS |
| No `.env` in archive | PASS |
| Database restore | PASS — 92 tables into scratch DB |
| Scratch database isolation | PASS |
| Cleanup | PASS |

Verified after restore: 92 tables present; `oc_congtrinhxaydung` = 19 rows.

Raw output: [`mariadb-restore-drill.txt`](mariadb-restore-drill.txt).

**Not covered:** offsite provider upload, object lock, key custody/escrow and a
production-size restore window (**OD-11**). The scratch database and the
temporary encrypted archive/key were deleted after the drill.
