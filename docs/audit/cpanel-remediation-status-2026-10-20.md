# cPanel Remediation Status — 2026-10-20

**Scope:** remaining P0/P1/P2 items and verification gaps from
`docs/audit/cpanel-functions-audit-2026-10-20.md`.

**Verification:** `C:\xampp\php\php.exe artisan test --compact` →
**267 passed / 1136 assertions / 0 failures**.

## Closed in this pass

| Area | What changed | Evidence |
|---|---|---|
| Account hygiene | `DemoUserSeeder` refuses production; migration disables legacy `bulk_*`/`*_test`/`*_ui_*` accounts; `deploy:verify` fails on active fixture accounts and remaining MD5/SHA1 hashes; handover/checklist credentials scrubbed. | `DemoUserSeeder.php`, `2026_10_20_000002_disable_legacy_fixture_accounts.php`, `VerifyProductionReadinessCommand.php` |
| Fail-closed sanitizer | HTMLPurifier remains primary; regex fallback replaced with a DOM allowlist that drops active tags/attributes and escapes if parsing fails. Lookalike/entity-encoded iframe hosts rejected. | `HtmlSanitizerService.php`, `HtmlSanitizerRegressionTest.php` |
| Legacy hash sunset | Migration requires both `LEGACY_HASH_MIGRATION=true` and a future `LEGACY_HASH_MIGRATION_UNTIL`; expired hashes are forced through the reset flow; `config:cache` test asserts default off. | `AuthController.php`, `config/auth.php`, `ConfigCacheSmokeTest.php`, `PasswordResetAndLegacySunsetTest.php` |
| Contact/career contract | Contact round-trip asserts `message` + `ip_address`; career API asserts the real `formtuyendung_id`; `cms:check-contact-integrity` reports historical NULL rows. | `ContactCareerContractTest.php`, `CheckContactIntegrityCommand.php` |
| Path containment | Shared `PathContainment` helper now guards CV download/delete/ZIP, media delete/bulk delete, and banner image references with realpath containment + encoded-traversal rejection. | `PathContainment.php`, `PathContainmentTest.php` |
| Authorization | Editor negative tests for single delete, bulk delete/status, PII/audit export, CV download, settings/tracking keys, and batch operations. CV download now requires admin/superadmin. | `AuthorizationMatrixTest.php`, `AuthorizesDestructiveActions.php` |
| Settings schema | Explicit allowlist replaces `'*' => 'nullable'`; unknown keys fail validation; homepage tracking/embed keys remain blocked. | `SettingUpdateRequest.php`, `SettingController.php` |
| Production config | API docs/spec gate uses `config('app.env')`; trusted-proxy middleware + `TRUSTED_PROXIES`; HSTS tests for configured HTTPS and proxy headers. | `TrustProxies.php`, `ProductionConfigurationTest.php`, `routes/web.php` |
| Public forms | Honeypot + time-trap + per-IP daily quotas + fail-closed CV storage quota on web/API contact and career paths. | `PublicFormGuard.php`, `config/cms.php`, `PublicFormGuardTest.php` |
| Upload pipeline | Server-detected MIME/extension, mandatory GD re-encode for images, CV PDF server check, PDF `attachment` + `nosniff` headers. | `UploadValidator.php`, `CareerService.php`, `public/.htaccess`, `UploadPipelineTest.php` |
| ZIP temp cleanup | Scheduler moved to `cms:cleanup-temp` (age + pattern scoped); test covers stale/fresh/unrelated files. | `CleanupTempCommand.php`, `TempCleanupCommandTest.php` |
| Password reset | Forgot/reset controllers + throttled routes + views using the existing broker/table; new admin accounts require an email. | `ForgotPasswordController.php`, `ResetPasswordController.php`, `UserAccountCreationTest.php` |
| Maintainability pilot | Award and History bulk actions now use the shared `HandlesBulkActions` trait with a cleanup hook; regression tests cover both. | `HandlesBulkActions.php`, `MaintainabilityPilotTest.php` |
| CDN assets | Admin login/layout now use the vendored Font Awesome assets instead of cdnjs; frontend assets were already self-hosted with SRI. | `admin/login.blade.php`, `admin/layouts/admin.blade.php` |

## Verification gaps covered

- Authorization matrix (`AuthorizationMatrixTest`)
- 21-payload XSS dataset + fallback + iframe lookalikes (`HtmlSanitizerRegressionTest`)
- Contact/web/API round-trip (`ContactCareerContractTest`)
- CV/media/banner traversal (`PathContainmentTest`)
- `config:cache` smoke (`ConfigCacheSmokeTest`)
- Deploy-verify negatives (`DeployVerifyGateTest`)

## Remaining operator actions (not code blockers)

1. Run migrations on production (`password_reset_tokens`, fixture-account disable) and rotate the live `admin`/`editor` passwords; seed passwords now come from env/random.
2. Set `TRUSTED_PROXIES` to the cPanel/Cloudflare proxy IPs if the app is proxy-terminated; keep `TRUSTED_PROXIES` empty for direct TLS.
3. The legacy-hash code path is closed by default and gated by a dated window. `deploy:verify` now fails while active MD5/SHA1 hashes remain; remove the branch after all users have reset.
4. Historical contact rows with NULL `message` cannot be reconstructed (legacy payload was never stored). Review/export them before pruning; `cms:check-contact-integrity` reports the count.
5. Server-level PDF headers are in `public/.htaccess` / root `.htaccess`; confirm the production vhost allows `mod_headers` overrides.
