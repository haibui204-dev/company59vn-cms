# Upload malware scanning (B-12)

**Status:** hook implemented, **disabled by default for local/dev**. No scanner
is installed on the application host and no system package was installed by
this card. Production must set `UPLOAD_AV_ENABLED=true` with
`UPLOAD_AV_FAIL_CLOSED=true` once ClamAV is deployed (see below); a disabled
hook is logged as a `warning` on every upload that would have been scanned.

## What is scanned

`config/uploads.php` → `uploads.av.scan_mimes` defaults to `application/pdf`.
The detected MIME (server-side `finfo`, not the client-supplied type) decides
whether a file is scanned:

| Upload path | Field | Scanned |
|---|---|---|
| Candidate CV (`CareerService::applyJob`) | `cv_file` | PDF only |
| Admin media library (`MediaController::upload`) | `file` | PDF only |
| Image uploads | — | no (images are re-encoded by `UploadValidator`) |

The scan runs **before** the file is moved to `public/uploads` or stored on the
private `local` disk. A rejected upload leaves no file and no database row.

## Enable ClamAV

1. Install ClamAV on the application host (owner/ops action, not part of B-12):

   ```bash
   # Debian/Ubuntu example
   apt-get install clamav clamav-daemon
   freshclam
   ```

2. Confirm the scanner works:

   ```bash
   clamscan --version
   clamscan --no-summary --infected --stdout /path/to/sample.pdf
   ```

3. Set the environment values on the host (names only; never commit values):

   ```dotenv
   UPLOAD_AV_ENABLED=true
   UPLOAD_AV_COMMAND=/usr/bin/clamscan
   UPLOAD_AV_TIMEOUT=30
   UPLOAD_AV_FAIL_CLOSED=true
   ```

4. Clear the config cache and restart PHP-FPM/queue workers:

   ```bash
   php artisan config:clear
   php artisan config:cache
   ```

5. Upload a harmless PDF and confirm the media row is created. Then test the
   rejection path with a scanner test signature **only on staging** (for
   example the EICAR test file renamed `.pdf`); confirm the upload is rejected
   and a `warning` log line with `Upload rejected by antivirus scanner` exists.

## Failure behaviour

| Scanner state | Result |
|---|---|
| Disabled (`UPLOAD_AV_ENABLED=false`, default) | Upload accepted without a scan; no process is started; `warning` logged (local/dev only). |
| Clean | Upload accepted. |
| Infected | **Always rejected**, generic validation message; signature is logged at `warning` and a PII-free `upload.av.infected` alert is dispatched. |
| Scanner error, timeout, missing binary | Rejected when `UPLOAD_AV_FAIL_CLOSED=true` (default); logged at `critical` and a PII-free `upload.av.error` alert is dispatched. |
| Scanner error with `UPLOAD_AV_FAIL_CLOSED=false` | Upload accepted; logged at `critical` and alerted. Not recommended. |

Alerts use the existing `App\Services\Operations\OperationsAlertHook` (the
B-06/B-17 receiver). They are silently skipped when no operations/backup
webhook is configured and never carry an email, IP, candidate name, filename
or storage path.

The user-facing message is always:

> Tệp tin không vượt qua kiểm tra an ninh. Vui lòng thử lại hoặc liên hệ bộ phận hỗ trợ.

No scanner signature, path or command output is returned to the browser.

## Command adapter

`App\Services\Uploads\ClamAvCommandScanner` builds an **argument array** and runs
it through Symfony Process. The `{file}` placeholder in
`uploads.av.arguments` is replaced with the uploaded file's real path. There is
no shell, so a hostile filename cannot inject a command.

Exit codes follow `clamscan`:

- `0` — clean
- `1` — infected (`<file>: <signature> FOUND`)
- any other code — error (rejected when `fail_closed=true`)

## Tests

`tests/Feature/UploadScanningTest.php` covers:

- disabled by default: no driver call, upload accepted;
- enabled + fake clean scanner: upload accepted, scanner called;
- enabled + fake infected scanner: upload rejected, no persistence;
- scanner error fails closed by default and can fail open only when configured;
- command adapter maps exit codes 0/1/2 to clean/infected/error.

## Rollback

Set `UPLOAD_AV_ENABLED=false` (or remove the env values) and clear the config
cache. No schema, data or dependency change is involved.
