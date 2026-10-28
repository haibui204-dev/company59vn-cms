#!/usr/bin/env python3
"""Live password-reset / stolen-session smoke for Company 59 CMS.

Requires a disposable database, MAIL_MAILER=log, and a temporary user:

    DAST_RESET_USER=... DAST_RESET_EMAIL=... DAST_OLD_PASS=... \
    DAST_NEW_PASS=... python scripts/password-reset-smoke.py http://127.0.0.1:8000

Exit 0 = all checks passed.
"""

from __future__ import annotations

import http.cookiejar
import json
import os
import re
import ssl
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

TIMEOUT = 20
LOG = os.path.join(os.path.dirname(__file__), "..", "company59-cms", "storage", "logs", "laravel.log")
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

    def request(self, method: str, path: str, data: dict | None = None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        headers = {"User-Agent": "C59-Reset-Smoke/1.0", "Accept": "*/*"}
        if data is not None:
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        req = urllib.request.Request(self.base + path, data=body, headers=headers, method=method)
        try:
            with self.opener.open(req, timeout=TIMEOUT) as response:
                return response.status, response.geturl(), response.headers, response.read()
        except urllib.error.HTTPError as error:
            return error.code, error.geturl(), error.headers, error.read()

    def get(self, path: str):
        return self.request("GET", path)

    def token(self, path: str) -> str:
        status, _, _, body = self.get(path)
        if status != 200:
            return ""
        match = re.search(r'name="_token" value="([^"]+)"', body.decode("utf-8", "replace"))
        return match.group(1) if match else ""

    def login(self, username: str, password: str) -> tuple[bool, str]:
        token = self.token("/cpanellogin/login")
        if not token:
            return False, "no csrf token"
        status, url, _, body = self.request(
            "POST",
            "/cpanellogin/login",
            {"_token": token, "username": username, "password": password},
        )
        ok = status == 200 and "/cpanellogin" in url and "/login" not in url
        return ok, url


def is_login(url: str) -> bool:
    return "/cpanellogin/login" in url


def main() -> int:
    args = [a for a in sys.argv[1:] if not a.startswith("--")]
    base = args[0] if args else "http://127.0.0.1:8000"
    username = os.environ.get("DAST_RESET_USER", "")
    email = os.environ.get("DAST_RESET_EMAIL", "")
    old_pass = os.environ.get("DAST_OLD_PASS", "")
    new_pass = os.environ.get("DAST_NEW_PASS", "")
    skip_throttled = "--skip-throttled" in sys.argv
    if not all([username, email, old_pass, new_pass]):
        print("Missing DAST_RESET_USER/EMAIL/OLD_PASS/NEW_PASS", file=sys.stderr)
        return 2

    # Two independent logged-in sessions (a real device and a "stolen" one).
    session_a = Session(base)
    session_b = Session(base)
    ok_a, _ = session_a.login(username, old_pass)
    ok_b, _ = session_b.login(username, old_pass)
    record("two sessions log in with the old password", ok_a and ok_b, f"a={ok_a} b={ok_b}")

    # Request a reset from a third, anonymous session.
    requester = Session(base)
    token = requester.token("/cpanellogin/forgot-password")
    before = os.path.getsize(LOG) if os.path.exists(LOG) else 0
    status, url, _, body = requester.request(
        "POST",
        "/cpanellogin/forgot-password",
        {"_token": token, "email": email},
    )
    text = body.decode("utf-8", "replace")
    record("reset request returns generic success", status == 200 and "Nếu email tồn tại" in text, f"status={status} url={url}")

    time.sleep(1)
    with open(LOG, "r", encoding="utf-8", errors="replace") as handle:
        handle.seek(before)
        log = handle.read()
    match = re.search(r"reset-password/([A-Za-z0-9]{20,})", log)
    reset_token = match.group(1) if match else ""
    record("reset token delivered to the mail log", bool(reset_token), f"token_len={len(reset_token)}")

    if reset_token:
        # Consume the token.
        resetter = Session(base)
        reset_path = "/cpanellogin/reset-password/" + reset_token + "?email=" + urllib.parse.quote(email)
        csrf = resetter.token(reset_path)
        status, url, _, body = resetter.request(
            "POST",
            "/cpanellogin/reset-password",
            {
                "_token": csrf,
                "token": reset_token,
                "email": email,
                "password": new_pass,
                "password_confirmation": new_pass,
            },
        )
        text = body.decode("utf-8", "replace")
        record("reset succeeds", status == 200 and is_login(url), f"status={status} url={url}")

        # Existing sessions must be invalid.
        status_a, url_a, _, _ = session_a.get("/cpanellogin")
        status_b, url_b, _, _ = session_b.get("/cpanellogin")
        record("original session invalidated after reset", is_login(url_a), f"status={status_a} url={url_a}")
        record("stolen session invalidated after reset", is_login(url_b), f"status={status_b} url={url_b}")

        # Old password fails, new password works.
        old_session = Session(base)
        old_ok, old_url = old_session.login(username, old_pass)
        record("old password rejected", not old_ok and is_login(old_url), f"url={old_url}")
        new_session = Session(base)
        new_ok, new_url = new_session.login(username, new_pass)
        record("new password accepted", new_ok, f"url={new_url}")

        # Token is one-time. Live reuse requires a fresh throttle window.
        if not skip_throttled:
            reuse = Session(base)
            reuse_path = "/cpanellogin/reset-password/" + reset_token + "?email=" + urllib.parse.quote(email)
            csrf = reuse.token(reuse_path)
            status, url, _, body = reuse.request(
                "POST",
                "/cpanellogin/reset-password",
                {
                    "_token": csrf,
                    "token": reset_token,
                    "email": email,
                    "password": new_pass,
                    "password_confirmation": new_pass,
                },
            )
            text = body.decode("utf-8", "replace")
            record("reset token cannot be reused", not is_login(url) and "không hợp lệ" in text.lower(), f"status={status} url={url}")

    # Unknown address must look identical to a known one.
    if not skip_throttled:
        unknown = Session(base)
        token = unknown.token("/cpanellogin/forgot-password")
        status, url, _, body = unknown.request(
            "POST",
            "/cpanellogin/forgot-password",
            {"_token": token, "email": "nobody-" + str(int(time.time())) + "@example.test"},
        )
        text = body.decode("utf-8", "replace")
        record("unknown email returns the same generic response", status == 200 and "Nếu email tồn tại" in text, f"status={status} url={url}")

    failed = [r for r in results if not r["ok"]]
    for item in results:
        print(("PASS " if item["ok"] else "FAIL ") + item["check"] + " — " + item["detail"])
    print(json.dumps({"base": base, "total": len(results), "failed": len(failed)}, ensure_ascii=False))
    return 0 if not failed else 1


if __name__ == "__main__":
    raise SystemExit(main())
