#!/usr/bin/env python3
"""Authenticated RBAC/DAST smoke for Company 59 CMS.

Runs against a disposable database with two temporary accounts (superadmin and
editor). Credentials come from environment variables so no test password is
committed:

    DAST_SUPER_USER=dast.super DAST_SUPER_PASS=... \
    DAST_EDITOR_USER=dast.editor DAST_EDITOR_PASS=... \
    python scripts/authenticated-smoke.py http://127.0.0.1:8000

Exit 0 = all checks passed, 1 = a privilege or session boundary failed.
"""

from __future__ import annotations

import http.cookiejar
import json
import os
import re
import ssl
import sys
import urllib.error
import urllib.parse
import urllib.request

TIMEOUT = 20
results: list[dict] = []


def record(name: str, ok: bool, detail: str) -> None:
    results.append({"check": name, "ok": ok, "detail": detail})


class Session:
    def __init__(self, base: str):
        self.base = base.rstrip("/")
        self.jar = http.cookiejar.CookieJar()
        handlers = [urllib.request.HTTPCookieProcessor(self.jar)]
        if self.base.startswith("https://"):
            handlers.append(urllib.request.HTTPSHandler(context=ssl.create_default_context()))
        self.opener = urllib.request.build_opener(*handlers)

    def request(self, method: str, path: str, data: dict | None = None, json_body: dict | None = None, headers: dict | None = None):
        url = self.base + path
        body = None
        hdrs = {"User-Agent": "C59-Auth-Smoke/1.0", "Accept": "*/*"}
        if headers:
            hdrs.update(headers)
        if data is not None:
            body = urllib.parse.urlencode(data).encode()
            hdrs["Content-Type"] = "application/x-www-form-urlencoded"
        elif json_body is not None:
            body = json.dumps(json_body).encode()
            hdrs["Content-Type"] = "application/json"
        req = urllib.request.Request(url, data=body, headers=hdrs, method=method)
        try:
            with self.opener.open(req, timeout=TIMEOUT) as response:
                return response.status, response.geturl(), response.headers, response.read()
        except urllib.error.HTTPError as error:
            return error.code, error.geturl(), error.headers, error.read()

    def token(self, path: str = "/cpanellogin") -> str | None:
        status, _, _, body = self.request("GET", path)
        if status != 200:
            return None
        text = body.decode("utf-8", "replace")
        match = re.search(r'<meta name="csrf-token" content="([^"]+)"', text)
        if match:
            return match.group(1)
        match = re.search(r'name="_token" value="([^"]+)"', text)
        return match.group(1) if match else None

    def login(self, login_path: str, username: str, password: str) -> bool:
        token = self.token(login_path)
        if not token:
            return False
        status, url, _, _ = self.request(
            "POST",
            login_path,
            data={"_token": token, "username": username, "password": password},
        )
        return status == 200 and "/cpanellogin" in url and "/login" not in url

    def logout(self) -> None:
        token = self.token("/cpanellogin")
        if token:
            self.request("POST", "/cpanellogin/logout", data={"_token": token})


def main() -> int:
    args = [a for a in sys.argv[1:] if not a.startswith("--")]
    base = args[0] if args else "http://127.0.0.1:8000"
    super_user = os.environ.get("DAST_SUPER_USER", "")
    super_pass = os.environ.get("DAST_SUPER_PASS", "")
    editor_user = os.environ.get("DAST_EDITOR_USER", "")
    editor_pass = os.environ.get("DAST_EDITOR_PASS", "")

    if not all([super_user, super_pass, editor_user, editor_pass]):
        print("Missing DAST_SUPER_USER/PASS or DAST_EDITOR_USER/PASS", file=sys.stderr)
        return 2

    super_session = Session(base)
    editor_session = Session(base)

    # Anonymous boundary.
    status, url, headers, _ = super_session.request("GET", "/cpanellogin/users")
    logged_out = "/cpanellogin/login" in url or "/cpanellogin/login" in (headers.get("Location") or "")
    record("anonymous admin redirects to login", logged_out, f"status={status} url={url}")

    # Superadmin session.
    ok = super_session.login("/cpanellogin/login", super_user, super_pass)
    record("superadmin login", ok, "login failed" if not ok else "ok")
    if ok:
        for path in ["/cpanellogin", "/cpanellogin/users", "/cpanellogin/contact", "/cpanellogin/audit-logs", "/cpanellogin/settings", "/cpanellogin/news/1/edit"]:
            status, _, _, body = super_session.request("GET", path)
            record(f"superadmin GET {path}", status == 200, f"status={status}")
            if status == 200 and path != "/cpanellogin/login":
                text = body.decode("utf-8", "replace")
                has_noindex = "noindex" in text.lower()
                record(f"admin {path} noindex", has_noindex, "noindex present" if has_noindex else "noindex missing")
        status, _, _, _ = super_session.request("GET", "/cpanellogin/mfa/setup")
        record("MFA setup hidden while disabled", status == 404, f"status={status}")
        super_session.logout()

    # Editor session.
    ok = editor_session.login("/cpanellogin/login", editor_user, editor_pass)
    record("editor login", ok, "login failed" if not ok else "ok")
    if ok:
        status, _, _, _ = editor_session.request("GET", "/cpanellogin")
        record("editor dashboard", status == 200, f"status={status}")
        status, _, _, _ = editor_session.request("GET", "/cpanellogin/news/1/edit")
        record("editor content edit", status == 200, f"status={status}")

        for path in ["/cpanellogin/users", "/cpanellogin/settings", "/cpanellogin/audit-logs", "/cpanellogin/contact", "/cpanellogin/formtuyendung"]:
            status, _, _, _ = editor_session.request("GET", path)
            record(f"editor denied {path}", status == 403, f"status={status} (expected 403)")

        token = editor_session.token("/cpanellogin")
        status, _, _, _ = editor_session.request(
            "POST",
            "/cpanellogin/users/1467/status",
            data={"_token": token or "", "status": "0"},
        )
        record("editor cannot disable a superadmin", status == 403, f"status={status} (expected 403)")

        status, _, _, _ = editor_session.request(
            "PUT",
            "/api/v1/admin/settings",
            json_body={"config_slogan": "DAST should not write"},
            headers={"X-CSRF-TOKEN": token or ""},
        )
        record("editor cannot use superadmin settings API", status == 403, f"status={status} (expected 403)")

        editor_session.logout()

    # Superadmin session must be gone after logout.
    status, url, headers, _ = super_session.request("GET", "/cpanellogin")
    logged_out = "/cpanellogin/login" in url or "/cpanellogin/login" in (headers.get("Location") or "")
    record("logout invalidates admin session", logged_out, f"status={status} url={url}")

    failed = [r for r in results if not r["ok"]]
    for item in results:
        print(("PASS " if item["ok"] else "FAIL ") + item["check"] + " — " + item["detail"])
    print(json.dumps({"base": base, "total": len(results), "failed": len(failed)}, ensure_ascii=False))
    return 0 if not failed else 1


if __name__ == "__main__":
    raise SystemExit(main())
