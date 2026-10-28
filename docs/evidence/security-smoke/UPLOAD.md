# Live upload-abuse smoke — 2026-10-28

`scripts/upload-smoke.py` runs against a disposable database with a temporary
superadmin account. Test files and database rows are removed after the run.

## Result — 9 checks, 0 failures

| Upload | Result |
|---|---|
| `shell.php` (PHP bytes) | rejected, no media row |
| `shell.jpg` (PHP bytes, image/jpeg) | rejected by server-side MIME detection |
| `x.svg` (script-bearing SVG) | rejected |
| `poly.gif` (GIF89a + PHP) | rejected/neutralised, no row |
| `valid.png` (real 1×1 PNG) | accepted; stored as UUID `.png`, no PHP bytes |
| Public CV `cv.php` | rejected, no application row |
| Public CV `cv.pdf` with PHP bytes | rejected |
| Public CV valid minimal PDF | accepted; stored under `private/cv/*.pdf` |
| Scan of `public/uploads` | no `.php`/`.phtml`/`.phar`/`.svg` artefacts |

Raw output: [`upload.txt`](upload.txt).

The live probe also exposed a locale-prefix accumulation on public form
redirects when no Referer was present (`/vi/vi/...`). Fixed with a localized
`StartSession` that stores the public path, plus regression tests; invalid and
valid submissions now redirect to `/tuyen-dung` / `/lien-he` (or `/en/...`).

The validation chain is `mimes` → `finfo` server MIME → `getimagesize` → GD
re-encode → UUID + server-derived extension. Public CVs are stored outside the
webroot under `private/cv`.

## Not covered

- Files near the 10 MB limit / PHP `post_max_size` behaviour.
- PDF JavaScript/embedded-file abuse, live ClamAV (disabled by default).
- Concurrent uploads, storage quota, CDN/WAF body inspection.
- Staging/production upload paths.
