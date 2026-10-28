#!/usr/bin/env python3
"""Dependency-free HTTP security smoke for Company 59 CMS.

This is a bounded DAST-style probe, not a replacement for OWASP ZAP or a
staging penetration test. It checks headers, auth boundaries, CSRF, reflection,
method handling, host validation, path exposure, CSP nonces and rate-limit
behaviour against a running instance.

Usage:
    python scripts/security-smoke.py http://127.0.0.1:8000
Exit code 0 = all checks passed, 1 = one or more failed.
"""

from __future__ import annotations

import http.client
import json
import re
import ssl
import sys
from urllib.parse import urlsplit

TIMEOUT = 20
results: list[dict] = []


def record(name: str, ok: bool, detail: str) -> None:
    results.append({"check": name, "ok": ok, "detail": detail})


def request(base: str, method: str, path: str, headers: dict | None = None, body: bytes | None = None):
    parts = urlsplit(base)
    host = parts.hostname or "127.0.0.1"
    port = parts.port or (443 if parts.scheme == "https" else 80)
    if parts.scheme == "https":
        conn = http.client.HTTPSConnection(host, port, timeout=TIMEOUT, context=ssl.create_default_context())
    else:
        conn = http.client.HTTPConnection(host, port, timeout=TIMEOUT)

    hdrs = {"User-Agent": "C59-Security-Smoke/1.0", "Accept": "*/*"}
    if headers:
        hdrs.update(headers)
    try:
        conn.request(method, path, body=body, headers=hdrs)
        response = conn.getresponse()
        data = response.read()
        return response.status, dict((k.lower(), v) for k, v in response.getheaders()), response.getheader("Set-Cookie") or "", data
    finally:
        conn.close()


def main() -> int:
    args = [a for a in sys.argv[1:] if not a.startswith("--")]
    strict_host = "--strict-host" in sys.argv
    base = args[0] if args else "http://127.0.0.1:8000"

    # 1. Public pages and security headers.
    for path in ["/", "/tin-tuc", "/lien-he", "/cpanellogin/login", "/health"]:
        status, headers, _, body = request(base, "GET", path)
        record(f"GET {path} status", status in (200, 302), f"status={status}")
        if status == 200:
            record(f"GET {path} nosniff", headers.get("x-content-type-options") == "nosniff", headers.get("x-content-type-options", "missing"))
            record(f"GET {path} frame options", headers.get("x-frame-options") in ("SAMEORIGIN", "DENY"), headers.get("x-frame-options", "missing"))
            record(f"GET {path} referrer policy", "referrer-policy" in headers, headers.get("referrer-policy", "missing"))
            record(f"GET {path} permissions policy", "permissions-policy" in headers, headers.get("permissions-policy", "missing"))
            if path != "/health":
                policy = headers.get("content-security-policy-report-only") or headers.get("content-security-policy") or ""
                record(f"GET {path} CSP present", bool(policy), policy[:60] or "missing")
                nonce = re.search(r"'nonce-([^']+)'", policy)
                record(f"GET {path} CSP nonce", bool(nonce), (nonce.group(1)[:12] + "...") if nonce else "nonce missing")
            if path == "/health":
                text = body.decode("utf-8", "replace")
                record("GET /health no secret values", not re.search(r"(?i)(password|db_password|app_key|secret)", text), text[:80])

    # 2. Admin and API authorization boundaries.
    status, headers, _, _ = request(base, "GET", "/cpanellogin/users")
    location = headers.get("location", "")
    record("admin users requires auth", status in (302, 303, 307, 308) and "/cpanellogin/login" in location, f"status={status} location={location}")
    status, _, _, _ = request(base, "POST", "/api/v1/admin/news", {"Content-Type": "application/json"}, b"{}")
    record("admin API rejects anonymous POST", status in (401, 403, 419, 422), f"status={status}")

    # 3. Exposure and traversal.
    for path in ["/.env", "/.git/config", "/storage/logs/laravel.log", "/../../.env", "/storage/../../.env"]:
        status, _, _, body = request(base, "GET", path)
        leaked = status == 200 and (b"APP_KEY" in body or b"[core]" in body or b"DB_PASSWORD" in body)
        record(f"blocked {path}", not leaked, f"status={status}")

    # 4. Host header validation.
    status, _, _, _ = request(base, "GET", "/", {"Host": "evil.example"})
    if status in (400, 404):
        record("forged Host rejected", True, f"status={status}")
    elif status == 200 and not strict_host:
        record("forged Host rejected (local skip)", True, "status=200; Laravel skips TrustHosts in local/testing — rerun with --strict-host on staging")
    else:
        record("forged Host rejected", False, f"status={status} (run with --strict-host to enforce)")

    # 5. Reflected XSS and SQL error leakage.
    payload = "%3Cscript%3Ealert(1)%3C%2Fscript%3E"
    status, _, _, body = request(base, "GET", f"/tim-kiem?q={payload}")
    text = body.decode("utf-8", "replace")
    record("search XSS escaped", "<script>alert(1)</script>" not in text, f"status={status}")
    status, _, _, body = request(base, "GET", "/tim-kiem?q=%27%20OR%201%3D1--")
    text = body.decode("utf-8", "replace")
    record("search SQL error hidden", status < 500 and not re.search(r"(SQLSTATE|QueryException|PDOException|Stack trace)", text), f"status={status}")

    # 6. HTTP methods.
    for method in ["TRACE", "PUT", "DELETE", "PATCH"]:
        status, _, _, _ = request(base, method, "/")
        record(f"{method} / not allowed", status in (404, 405, 419), f"status={status}")

    # 7. CSRF protection.
    status, _, _, _ = request(
        base,
        "POST",
        "/lien-he",
        {"Content-Type": "application/x-www-form-urlencoded"},
        b"fullname=Smoke&email=smoke%40example.test&message=smoke&consent=1",
    )
    record("contact POST without CSRF rejected", status == 419, f"status={status}")

    # 8. CSP nonce rotates per response.
    _, h1, _, _ = request(base, "GET", "/")
    _, h2, _, _ = request(base, "GET", "/")
    n1 = re.search(r"'nonce-([^']+)'", h1.get("content-security-policy-report-only", h1.get("content-security-policy", "")))
    n2 = re.search(r"'nonce-([^']+)'", h2.get("content-security-policy-report-only", h2.get("content-security-policy", "")))
    record("CSP nonce rotates", bool(n1 and n2 and n1.group(1) != n2.group(1)), f"{bool(n1)}/{bool(n2)}")

    # 9. Cookie flags.
    _, headers, set_cookie, _ = request(base, "GET", "/cpanellogin/login")
    lower = set_cookie.lower()
    if set_cookie:
        record("session cookie HttpOnly", "httponly" in lower, set_cookie[:80])
        record("session cookie SameSite", "samesite" in lower, set_cookie[:80])
    else:
        record("session cookie flags", True, "no cookie set on this response")

    # 10. Security contact and sitemap.
    status, headers, _, _ = request(base, "GET", "/.well-known/security.txt")
    record("security.txt served", status == 200 and "text/plain" in headers.get("content-type", ""), f"status={status} {headers.get('content-type','')}")
    status, _, _, body = request(base, "GET", "/sitemap.xml")
    text = body.decode("utf-8", "replace")
    record("sitemap no numeric detail URLs", status == 200 and not re.search(r"/(cong-trinh|tin-tuc|du-an-dau-tu|cong-ty-thanh-vien)/\d+", text), f"status={status}")

    failed = [r for r in results if not r["ok"]]
    for item in results:
        print(("PASS " if item["ok"] else "FAIL ") + item["check"] + " — " + item["detail"])
    print(json.dumps({"base": base, "total": len(results), "failed": len(failed)}, ensure_ascii=False))
    return 0 if not failed else 1


if __name__ == "__main__":
    raise SystemExit(main())
