# Incident response runbook — Company 59 CMS

**Status:** runbook and contact placeholders only. No incident drill has been run,
no on-call rota is configured, and no production provider is connected. Contact
values and the alert receiver remain **OD-21** owner decisions. Do not invent
names, phone numbers or email addresses in the repository.

**Applies to:** the public site, the `/cpanellogin` CMS, the `/api/v1` API, the
database, media/CV storage, backups and the hosting/edge account.

**Related documents**

- [`../deployment/production-runbook.md`](../deployment/production-runbook.md) — deployment, B-17 controls, health checks and provider verification.
- [`../deployment/backup-restore.md`](../deployment/backup-restore.md) — backup failure and restore procedure.
- [`logging-retention-siem.md`](logging-retention-siem.md) — logs, retention and SIEM fields.
- [`dependency-review.md`](dependency-review.md) — vulnerable-dependency path.
- [`../security/csp-policy.md`](../security/csp-policy.md) — CSP reports and enforcement.
- [`../../SECURITY.md`](../../SECURITY.md) — vulnerability disclosure.

---

## 1. Roles

| Role | Responsibility | Filled by |
|---|---|---|
| **Incident commander (IC)** | Declares severity, owns the timeline and decisions, approves containment | Owner/on-call lead (placeholder `OPS_INCIDENT_CONTACT`) |
| **Operations lead** | Runs `/health`, `ops:check`, logs, database/cache/host checks, deploy or rollback | Web/ops engineer |
| **Security lead** | Leads suspected compromise, credential rotation, evidence handling | Security owner |
| **Communications lead** | Owns internal updates and any approved public/status-page message | Owner or delegate (`OPS_STATUS_PAGE_URL`) |
| **Scribe** | Keeps the incident note and evidence index; never pastes secrets or raw PII | Any team member |
| **Escalation** | Owner/management decision for legal, PII, military/partner or public disclosure | `OPS_INCIDENT_ESCALATION` |

One person may hold more than one role in a small team. The IC is always named
before containment work starts.

## 2. Severity and response targets

| Severity | Examples | First response | Update cadence |
|---|---|---|---|
| **SEV-1** | Site or CMS down; confirmed breach or admin takeover; destructive data loss; backups failing > 24 h; malware served | Immediately; page the IC and security lead | Every 30 min until contained |
| **SEV-2** | Login broken for a role; mail/queue stalled; sustained 5xx; database/cache degraded; backup failed once | Acknowledge within 15 min | Every 2 h |
| **SEV-3** | Single feature degraded; elevated errors without data risk; isolated CSP/report anomaly | Next business day | Daily |

Response targets are best-effort until the owner records an on-call rota and
provider escalation path. They are not a contractual SLA.

## 3. Detect and record

Open an incident note before changing anything. Record:

- start time (UTC+7) and detector (alert, user report, log review, provider);
- affected hosts, endpoints, roles and environments;
- first evidence: request ID, HTTP status, log line, alert payload, screenshot;
- whether personal data, candidate CVs or contact messages may be involved;
- the current severity and IC.

Do **not** paste passwords, tokens, cookies, connection strings, CV contents or
contact-form contents into the note, chat or ticket. If a secret is exposed,
record only its name and rotate it.

Useful first commands (run from the application root, on the affected host only):

```bash
php artisan ops:check
php artisan ops:check --json
curl -sS -o /dev/null -w '%{http_code}\n' https://<host>/health
curl -sS https://<host>/health
php artisan queue:failed
php artisan about
```

`ops:check` prints the state of the `OPS_*` controls and five runtime checks
without printing the webhook URL. `/health` returns only check names and
`ok`/`failed`.

## 4. Triage decision tree

1. **Is the site reachable?**
   - No → check DNS/edge, TLS certificate, host, PHP-FPM, web server, then `/health/live`.
   - Yes but errors → check `/health` (database/cache/queue/storage), then logs and recent deploy.
2. **Is it a suspected compromise?**
   - Unexpected admin account/session, new plugin/file, defacement, spam, malware download, unusual export → treat as **SEV-1 security** and preserve evidence before cleanup.
3. **Is personal data involved?**
   - CV/contact/audit export or database access → involve the owner/legal path immediately; do not delete rows or logs.
4. **Is it a dependency advisory?**
   - Follow [`dependency-review.md`](dependency-review.md); do not hot-patch `vendor/` by hand.
5. **Is it only a documentation/SEO/indexing issue?**
   - Typically SEV-3; keep the evidence and route to the SEO/ops owner.

## 5. Containment playbooks

### 5.1 Site down / 5xx / database or cache failure

1. Confirm scope with `/health/live` (app process) and `/health` (dependencies).
2. If a deploy preceded the failure, roll back the last release (files + caches) and re-check.
3. If the database is down, do not run `migrate:fresh`, `db:wipe` or a destructive restore. Follow [`../deployment/backup-restore.md`](../deployment/backup-restore.md).
4. If cache is corrupt, clear only the application cache (`php artisan cache:clear`) after recording the symptom; do not flush the whole host.
5. If storage is full, remove only rotated logs/old temp files after confirming backups; never delete CVs or uploads.
6. Keep the site in maintenance mode only with an owner-approved message:
   `php artisan down --secret=<one-time-secret>` (do not commit the secret).

### 5.2 Suspected admin takeover or credential exposure

1. Disable the affected account and revoke its sessions (`session_version`/logout-all path); change the password from a trusted host.
2. Rotate `APP_KEY` only with a planned session/encrypted-data impact assessment; rotate database, mail, webhook and provider credentials as indicated.
3. Review `audit_logs` for logins, role changes, settings, exports, CV downloads and destructive actions; export a read-only copy for evidence.
4. Check for new admin users, changed role grants, altered redirects/SEO settings and modified files.
5. Preserve web-server, application and edge logs before cleanup.

### 5.3 Malware or malicious upload

1. Do not open or download the suspect file on a workstation.
2. Quarantine the file at the storage/provider layer and record its path/hash.
3. If AV is enabled, confirm the `warning`/`critical` log entry and the rejected row; if disabled (default), treat the file as hostile until scanned externally.
4. Review upload routes, MIME checks and the `.htaccess`/Nginx execution-deny rules; confirm no script executed.
5. Rotate any credential the file may have exposed and notify the owner if PII is involved.

### 5.4 Personal-data breach (CV/contact/audit data)

1. Stop further access without destroying evidence; restrict the affected account/path.
2. Identify the data categories, approximate record count, time window and recipients.
3. Do not publish identities or raw records in the incident channel.
4. Escalate to the owner/legal decision-maker; the notification duty and wording are owner/legal decisions (OD-13/OD-21), not an engineering choice.
5. Preserve a chain-of-custody note: who accessed what, when, and where the copy is stored.

### 5.5 Backup failure or failed restore

1. Treat any backup failure as **SEV-2/SEV-1** depending on the last verified restore.
2. Follow [`../deployment/backup-restore.md`](../deployment/backup-restore.md) §5 (failure) and §8 (restore).
3. Do not prune, overwrite or "repair" backup archives until a second copy is verified.
4. Confirm the alert reached the operations hook; if alerts are disabled, the failure is only in logs.
5. Record the achieved RPO/RTO; if the RTO is exceeded, open a follow-up action.

### 5.6 Mail or queue outage

1. Check `failed_jobs`, the queue worker and the mail provider status.
2. Retry only after fixing the cause; avoid duplicate sends to candidates/contacts.
3. Never print message bodies or recipient PII in the incident note.
4. Confirm password-reset and contact acknowledgements recover before closing.

### 5.7 SEO hijack, spam indexation or canonical regression

1. Check `robots.txt`, `sitemap.xml`, canonical/hreflang and redirect rules from a clean network.
2. Disable a bad redirect/alias at the CMS, flush the public cache, and re-check one-hop behaviour.
3. Do not mass-delete content or redirects; export the affected rows first.
4. Request removal/reindex only through the owner's Search Console/Bing account.

## 6. Recovery and verification

Before closing an incident, verify:

- `GET /health` is 200 with all checks `ok`; `/health/live` is 200;
- `php artisan ops:check` exits 0 (or every non-ok is explained);
- login, logout, password reset, CV download, contact/career submission and one public detail page work;
- the last backup exists and its checksum verifies;
- the fix is deployed from a reviewed source, not a hand-edited `vendor/` or `.env`;
- alerts and logs are working and contain no secret/PII.

Record the commands, outputs, request IDs, edge rule IDs and deploy/rollback
references in the incident note. Keep the evidence access-controlled.

## 7. Communications

- Internal updates: IC-approved facts only; state impact, action and next update time.
- Public/status page: only the owner/communications lead publishes; no speculation, no personal data, no attacker detail that increases risk.
- Regulator/customer/partner notification: owner/legal decision.
- Preserve the original alert and message text; do not rewrite history.

## 8. Post-incident review

Within **5 business days** of closure, the IC records:

1. timeline (detection → containment → recovery → closure);
2. root cause and contributing factors;
3. what worked and what slowed response;
4. action items with owner and due date (code, config, runbook, alert, access);
5. whether this runbook, the production runbook, the backup runbook or the
   dependency policy needs an update.

No blame in the review; the output is a safer system and a tested runbook.

## 9. Drills and readiness

| Drill | Frequency | Status |
|---|---|---|
| Health/alert notification test | Before go-live, then quarterly | **NOT RUN** |
| Restore from an encrypted backup | Before go-live, then quarterly | SQLite drill only; MySQL **NOT RUN** |
| Suspected-takeover tabletop | Before go-live, then annually | **NOT RUN** |
| Contact/rota verification | Quarterly | **NOT RUN** — placeholders |

Drill evidence belongs in the release/operations record, not in this document.
