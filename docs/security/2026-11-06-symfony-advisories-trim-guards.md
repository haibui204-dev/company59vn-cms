# 2026-11-06: Symfony audit advisories + admin query trim guards

- **Date:** 2026-11-06
- **Repo:** `company59vn-cms` (workspace `D:\Web 59`, app in `company59-cms/`)
- **Branch/PR:** `fix/symfony-audit-trim-guards` @ `6d6ebb6` (from `release/b-hardening-12.70.1`)  
  PR: https://github.com/haibui204-dev/company59vn-cms/pull/new/fix/symfony-audit-trim-guards
- **Stack:** Laravel 12.70.1

## Why
Post-RC `composer audit` reported **8 advisories across 5 Symfony packages** (would fail the blocking CI audit gate). Admin search/filter endpoints could throw a `TypeError` (500) when `trim()` received array query input (e.g. `?q[]=x`).

## What changed
| Area | File | Change |
|---|---|---|
| Dependencies | `company59-cms/composer.lock` | `composer update symfony/http-foundation symfony/http-kernel symfony/mime symfony/routing symfony/yaml --with-all-dependencies` (**10** packages). http-foundation/http-kernel/routing/yaml 7.4.21→7.4.23, mime 7.4.19→7.4.22. **Note:** includes `symfony/deprecation-contracts` 3.7.1→3.8.1 (minor) — review compat/deprecations. `vendor/` not committed. |
| Admin robustness | `company59-cms/app/Http/Controllers/Admin/SearchAdminController.php` | `q`: `is_string($q) ? trim($q) : ''`. |
| Admin robustness | `company59-cms/app/Http/Controllers/Admin/MediaController.php` | `index` `q`, `api` `q` + `folder`: string-guarded trim. |
| Admin robustness | `company59-cms/app/Http/Controllers/Admin/RedirectController.php` | `q`: string-guarded trim. |

## Verification (local, `company59-cms`)
- `php composer.phar validate` — OK
- `php composer.phar audit --locked` — **No security vulnerability advisories found**
- `php artisan test` — **592 passed (4500 assertions)**

## Release / deploy
- **Deploy with `composer install` from the committed lockfile** (lockfile commit does not update deployed `vendor/`).
- Re-run canonical CI/release gates (incl. MySQL suite if required). Watch for deprecations from `deprecation-contracts` minor bump.
- Update audit evidence/status docs; re-tag/re-freeze the RC if the release tag must include this fix. RC tag previously pointed at the pre-fix lockfile.
- GitHub noted 4 Dependabot vulnerabilities on the default branch at push time — confirm which remain after merge: https://github.com/haibui204-dev/company59vn-cms/security/dependabot

## Follow-ups
- Add/confirm malformed-query tests (`q[]`, `folder[]`) for these admin endpoints.
- `/vi*` 404 is cosmetic/routing behavior — only change with an explicit SEO decision (301 to root locale).

## Notes
- Graphify graphs (`graphify-out/`, local/untracked) optional to refresh: `graphify update "D:\Web 59"`.
