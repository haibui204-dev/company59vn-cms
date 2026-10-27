# Logging, retention and SIEM guidance

**Status:** guidance only. **No log shipping or SIEM integration is implemented
or verified.** `OPS_LOG_SHIPPING_ENABLED=false` and
`OPS_LOG_SHIPPING_DESTINATION` is empty by default. The provider, receiver,
retention and legal basis remain **OD-21** / **OD-13** owner decisions.

This document defines what to collect, what must never be collected, how long to
keep it, and how to connect a SIEM without leaking credentials or personal data.

---

## 1. Current logging surface

| Source | Where | Current setting | Notes |
|---|---|---|---|
| Laravel application log | `storage/logs/laravel-YYYY-MM-DD.log` | `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `LOG_DAILY_DAYS=14` (production template) | Rotated daily; local default may be `single`/`debug` |
| Audit trail | `audit_logs` table / CMS audit viewer | Retention default **90 days**, placeholder | Auth, role/user, settings, PII views/downloads, exports, destructive actions |
| Web server / PHP-FPM | Host/provider logs | Provider-defined | Access/error logs, TLS, rewrite/403 events |
| Edge/WAF/CDN | Provider console | **None configured** | OD-21; no provider selected |
| Backup job | `backup_created` / `backup_failed` audit rows and alert hook | Alerts **disabled** by default | See B-06 backup runbook |
| Health probes | `/health`, `/health/live` responses | Not persisted by the app | External monitor should store status/latency |
| Queue | `jobs`, `failed_jobs`, worker output | Database queue; worker logs | Failed jobs can contain payloads; treat as sensitive |

The application logs a request ID (`X-Request-ID`), method, URI and client IP in
the request context. Do not add request bodies, form contents, CVs, passwords,
tokens, cookies, session IDs, SQL bind values or provider secrets.

## 2. Data classification and redaction

| Data | Classification | Logging rule |
|---|---|---|
| Passwords, `APP_KEY`, DB/mail/webhook tokens, session IDs | Secret | **Never log.** Rotate if exposed. |
| Candidate CV content, contact-form message bodies | Personal / restricted | **Never log.** Log an ID/status only. |
| Name, email, phone, IP address | Personal data | Minimise; log only what the audit/security purpose requires. Do not export to a SIEM without an approved basis (OD-13). |
| `audit_logs` rows | Restricted | Access-controlled; export only through the audited export path. |
| Request ID, route, status, latency, user/role identifier | Operational | Safe when not combined into a profile beyond need. |
| Edge/WAF rule IDs, ASN/country | Security | Retain per provider policy; do not publish origin IPs. |

Before enabling shipping, sample the payload and confirm no secrets/PII. The
operations alert hook already redacts secret-looking keys and values, but that is
a safety net, **not** permission to log sensitive data.

## 3. Retention baseline (proposal, not approved)

| Data | Proposed retention | Decision |
|---|---|---|
| Application logs (local) | 14 days | `LOG_DAILY_DAYS`; owner can extend with disk/cost review |
| Audit log rows | **90 days placeholder** | **OD-13** must approve; do not schedule pruning before approval |
| Offsite audit copy | 90 days with immutability | **OD-11/OD-13**; disabled |
| Web-server access logs | 30–90 days | Provider/owner |
| Edge/WAF logs | Provider default, ≥ 90 days for security events | **OD-21** |
| Backup archives | 30 days local / 90 days offsite | B-06 defaults; **OD-11** |
| Incident evidence | Until closure + legal hold | IC/owner |

The 90-day audit figure matches the shipped `audit:prune --days=90` default and
is **not** a legal opinion. Retention must also respect candidate/contact PII
rules (OD-13), legal hold and any military/partner contractual requirement.

## 4. SIEM integration outline (not implemented)

When OD-21 names a provider:

1. **Pick the transport.** HTTPS webhook/agent or syslog over TLS. No plaintext
   syslog over the public internet; no shared credentials in a URL.
2. **Ship structured JSON.** One event per line with: timestamp (UTC and UTC+7),
   environment, host, app version, request ID, event type, severity, route,
   status, latency, user/role identifier (not email/name unless approved),
   source IP (truncated/hashed if required), edge rule ID.
3. **Separate streams.** Application security events, access logs, audit rows,
   backup/ops alerts and edge/WAF events should keep their source type so
   retention and access can differ.
4. **Redact at the edge of the app**, before the shipper. Do not rely on the SIEM
   to remove secrets.
5. **Restrict access.** SIEM users are named; queries/exports are logged; no
   shared analyst account.
6. **Time sync.** NTP on hosts and edge; store UTC; display UTC+7 for operators.
7. **Test the pipeline** with a synthetic event that contains no real PII, then a
   controlled application warning, then a provider alert. Verify receipt,
   parsing, alert routing and retention.
8. **Failure behaviour.** A shipper outage must not block requests; buffer with a
   bounded local queue and alert on sustained delivery failure.

Suggested detection rules (same set as the production runbook §9.6): 5xx rate,
mail failure, queue backlog/failed jobs, backup failure/missing backup, login
anomalies/lockouts, health non-200, TLS expiry, disk > 85%, database saturation,
WAF blocks/challenges, CSP violation spike, new admin user/role change, bulk
export/download, and unexpected outbound connection.

## 5. Audit-trail handling

- Use the CMS audit viewer/export for investigations; exports are themselves
  audited and CSV-formula-neutralised.
- Do not edit or delete `audit_logs` during an incident. Preserve a read-only
  copy and record its hash.
- Pruning is **disabled by default in practice** because the retention period is
  unapproved. If approved:
  `php artisan audit:prune --days=<approved-days> --force` (review first; it deletes rows).
- Offsite/immutable audit copy stays disabled until OD-11/OD-13 name an
  encrypted, access-controlled destination.

## 6. Operational checks

```bash
php artisan ops:check
php artisan ops:check --json
tail -n 100 storage/logs/laravel-$(date +%F).log
php artisan queue:failed
```

Check that `OPS_LOG_SHIPPING_ENABLED` is still false unless a provider is
actually configured. `ops:check` reports the control state; it does **not** prove
delivery.

## 7. Residual gaps

1. No SIEM, no log shipper, no receiver — **NOT RUN**.
2. No approved audit/PII retention period — OD-13.
3. No edge/WAF logs — OD-21.
4. No external uptime monitor — OD-21.
5. No log-integrity/WORM storage for audit copies — OD-11.
6. Application log level in the production template is `warning`; confirm the
   chosen level still captures the security events you alert on before go-live.
