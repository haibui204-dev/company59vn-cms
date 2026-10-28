#!/usr/bin/env python3
"""Live upload-abuse smoke for Company 59 CMS.

Runs against a disposable database and a superadmin session. Verifies that
executable/SVG/polyglot uploads are rejected or neutralised, while a valid image
and PDF still work.

    DAST_SUPER_USER=... DAST_SUPER_PASS=... \
    python scripts/upload-smoke.py http://127.0.0.1:8000

Exit 0 = all checks passed, 1 = an unsafe upload was accepted.
"""

from __future__ import annotations

import base64
import http.cookiejar
import json
import os
import re
import sqlite3
import ssl
import sys
import urllib.error
import urllib.parse
import urllib.request

TIMEOUT = 30
results: list[dict] = []
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "company59-cms"))
DB = os.path.join(ROOT, "database", "dast.sqlite")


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

    def request(self, method: str, path: str, body: bytes | None = None, content_type: str | None = None):
        headers = {"User-Agent": "C59-Upload-Smoke/1.0", "Accept": "*/*"}
        if content_type:
            headers["Content-Type"] = content_type
        req = urllib.request.Request(self.base + path, data=body, headers=headers, method=method)
        try:
            with self.opener.open(req, timeout=TIMEOUT) as response:
                return response.status, response.geturl(), response.headers, response.read()
        except urllib.error.HTTPError as error:
            return error.code, error.geturl(), error.headers, error.read()

    def get(self, path: str):
        return self.request("GET", path)

    def post_form(self, path: str, fields: dict):
        body = urllib.parse.urlencode(fields).encode()
        return self.request("POST", path, body, "application/x-www-form-urlencoded")

    def post_multipart(self, path: str, fields: dict, files: list[tuple[str, str, str, bytes]]):
        boundary = "----C59UploadSmoke" + base64.urlsafe_b64encode(os.urandom(12)).decode().rstrip("=")
        chunks: list[bytes] = []
        for key, value in fields.items():
            chunks.append(f"--{boundary}\r\nContent-Disposition: form-data; name=\"{key}\"\r\n\r\n{value}\r\n".encode())
        for field, filename, mime, data in files:
            chunks.append(
                f"--{boundary}\r\nContent-Disposition: form-data; name=\"{field}\"; filename=\"{filename}\"\r\nContent-Type: {mime}\r\n\r\n".encode()
                + data
                + b"\r\n"
            )
        chunks.append(f"--{boundary}--\r\n".encode())
        return self.request("POST", path, b"".join(chunks), f"multipart/form-data; boundary={boundary}")

    def token(self, path: str = "/cpanellogin/media") -> str:
        status, _, _, body = self.get(path)
        text = body.decode("utf-8", "replace")
        match = re.search(r'<meta name="csrf-token" content="([^"]+)"', text) or re.search(r'name="_token" value="([^"]+)"', text)
        return match.group(1) if match else ""

    def login(self, username: str, password: str) -> bool:
        status, _, _, body = self.get("/cpanellogin/login")
        text = body.decode("utf-8", "replace")
        match = re.search(r'name="_token" value="([^"]+)"', text)
        if not match:
            return False
        status, url, _, _ = self.post_form("/cpanellogin/login", {"_token": match.group(1), "username": username, "password": password})
        return status == 200 and "/cpanellogin" in url and "/login" not in url


def media_rows() -> list[dict]:
    with sqlite3.connect(DB) as conn:
        conn.row_factory = sqlite3.Row
        return [dict(row) for row in conn.execute("SELECT * FROM oc_media ORDER BY id")]


def application_rows() -> list[dict]:
    with sqlite3.connect(DB) as conn:
        conn.row_factory = sqlite3.Row
        return [dict(row) for row in conn.execute("SELECT * FROM oc_formtuyendung ORDER BY formtuyendung_id")]


def cleanup(media_before: set[int], app_before: set[int]) -> None:
    with sqlite3.connect(DB) as conn:
        for row in conn.execute("SELECT id,file_path FROM oc_media"):
            if row[0] not in media_before:
                path = os.path.join(ROOT, "public", row[1])
                if os.path.isfile(path):
                    os.unlink(path)
                conn.execute("DELETE FROM oc_media WHERE id=?", (row[0],))
        for row in conn.execute("SELECT formtuyendung_id,cv_file FROM oc_formtuyendung"):
            if row[0] not in app_before:
                for base in [os.path.join(ROOT, "storage", "app", "private"), os.path.join(ROOT, "storage", "app")]:
                    path = os.path.join(base, str(row[1] or ""))
                    if row[1] and os.path.isfile(path):
                        os.unlink(path)
                conn.execute("DELETE FROM oc_formtuyendung WHERE formtuyendung_id=?", (row[0],))
        conn.commit()


def main() -> int:
    base = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8000"
    user = os.environ.get("DAST_SUPER_USER", "")
    password = os.environ.get("DAST_SUPER_PASS", "")
    if not user or not password:
        print("DAST_SUPER_USER / DAST_SUPER_PASS required", file=sys.stderr)
        return 2

    session = Session(base)
    if not session.login(user, password):
        print("login failed", file=sys.stderr)
        return 2

    media_before = {row["id"] for row in media_rows()}
    app_before = {row["formtuyendung_id"] for row in application_rows()}
    token = session.token("/cpanellogin/media")

    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=")
    php = b'<?php echo "pwn"; ?>'

    def upload(name: str, filename: str, mime: str, data: bytes, expect_accept: bool):
        before = {row["id"] for row in media_rows()}
        status, _, _, _ = session.post_multipart(
            "/cpanellogin/media/upload",
            {"_token": token, "alt_text": "smoke", "title": "smoke"},
            [("file", filename, mime, data)],
        )
        after = media_rows()
        new = [row for row in after if row["id"] not in before]
        if expect_accept:
            ok = len(new) == 1 and new[0]["mime_type"].startswith("image/")
            detail = f"status={status} new={len(new)}"
            if new:
                path = os.path.join(ROOT, "public", new[0]["file_path"])
                if os.path.isfile(path):
                    stored = open(path, "rb").read()
                    ok = ok and b"<?php" not in stored and "svg" not in new[0]["file_path"].lower()
                    detail += f" stored={new[0]['file_path']} php={b'<?php' in stored}"
        else:
            ok = len(new) == 0
            detail = f"status={status} new={len(new)} (expected 0)"
        record(name, ok, detail)

    upload("media rejects .php extension", "shell.php", "application/x-php", php, False)
    upload("media rejects PHP bytes named .jpg", "shell.jpg", "image/jpeg", php, False)
    upload("media rejects SVG with script", "x.svg", "image/svg+xml", b"<svg onload=alert(1)>", False)
    upload("media neutralises GIF/PHP polyglot", "poly.gif", "image/gif", b"GIF89a" + php, False)
    upload("media accepts a real PNG", "valid.png", "image/png", png, True)

    # Public CV upload.
    status, _, _, body = session.get("/tuyen-dung")
    html = body.decode("utf-8", "replace")
    token_match = re.search(r'name="_token" value="([^"]+)"', html)
    recruitment_match = re.search(r'name="recruitment_id" value="(\d+)"', html)
    if not token_match or not recruitment_match:
        record("public careers form discoverable", False, "token or recruitment id missing")
    else:
        form = {
            "_token": token_match.group(1),
            "recruitment_id": recruitment_match.group(1),
            "fullname": "Upload Smoke",
            "email": "upload-smoke@example.test",
            "phone": "0900000000",
            "cover_letter": "upload smoke",
            "consent": "1",
            "website_url": "",
            "form_loaded_at": "1",
        }

        def apply_cv(name: str, filename: str, mime: str, data: bytes, expect_accept: bool):
            before = {row["formtuyendung_id"] for row in application_rows()}
            status, _, _, _ = session.post_multipart("/tuyen-dung/nop-ho-so", form, [("cv_file", filename, mime, data)])
            new = [row for row in application_rows() if row["formtuyendung_id"] not in before]
            if expect_accept:
                ok = len(new) == 1 and str(new[0]["cv_file"]).lower().endswith(".pdf")
                detail = f"status={status} new={len(new)} path={new[0]['cv_file'] if new else '-'}"
            else:
                ok = len(new) == 0
                detail = f"status={status} new={len(new)} (expected 0)"
            record(name, ok, detail)

        apply_cv("public CV rejects .php extension", "cv.php", "application/pdf", php, False)
        apply_cv("public CV rejects PHP bytes named .pdf", "cv.pdf", "application/pdf", php, False)
        apply_cv("public CV accepts a real PDF", "cv.pdf", "application/pdf", b"%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n", True)

    # No executable artefacts anywhere in public.
    offenders = []
    for directory, _, files in os.walk(os.path.join(ROOT, "public", "uploads")):
        for file in files:
            if re.search(r"\.(php\d?|phtml|phar|svg)$", file, re.I):
                offenders.append(os.path.join(directory, file))
    record("no executable uploads in public/uploads", not offenders, ", ".join(offenders[:5]) or "clean")

    cleanup(media_before, app_before)
    session.get("/cpanellogin/logout")

    failed = [r for r in results if not r["ok"]]
    for item in results:
        print(("PASS " if item["ok"] else "FAIL ") + item["check"] + " — " + item["detail"])
    print(json.dumps({"base": base, "total": len(results), "failed": len(failed)}, ensure_ascii=False))
    return 0 if not failed else 1


if __name__ == "__main__":
    raise SystemExit(main())
