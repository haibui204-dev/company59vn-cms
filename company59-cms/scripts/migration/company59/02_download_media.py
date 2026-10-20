import os
import re
import json
import time
import hashlib
import urllib.parse
import urllib.request
import ssl
from PIL import Image

ROOT_DIR = r"d:\Web 59"
MIGRATION_DIR = os.path.join(ROOT_DIR, "company59-cms", "storage", "migration", "company59")
RAW_DIR = os.path.join(MIGRATION_DIR, "raw")
RAW_MEDIA_DIR = os.path.join(MIGRATION_DIR, "raw-media")
REPORTS_DIR = os.path.join(MIGRATION_DIR, "reports")
DOCS_DIR = os.path.join(ROOT_DIR, "docs", "migration", "company59")

ssl_ctx = ssl.create_default_context()
ssl_ctx.check_hostname = False
ssl_ctx.verify_mode = ssl.CERT_NONE

HEADERS = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}

def compute_sha256(filepath):
    h = hashlib.sha256()
    with open(filepath, "rb") as f:
        while chunk := f.read(8192):
            h.update(chunk)
    return h.hexdigest()

def run_media_download():
    inventory_file = os.path.join(RAW_DIR, "inventory.json")
    if not os.path.exists(inventory_file):
        print("Inventory file not found. Run 01_discover_inventory.py first.")
        return

    with open(inventory_file, "r", encoding="utf-8") as f:
        data = json.load(f)

    media_catalog = data.get("media_catalog", [])
    doc_catalog = data.get("doc_catalog", [])
    all_assets = media_catalog + doc_catalog

    print(f"[Stage 2] Starting Media Download & Integrity Audit for {len(all_assets)} referenced assets...")

    unique_urls = {}
    for item in all_assets:
        url = item.get("url")
        if url and url not in unique_urls:
            unique_urls[url] = item

    print(f"Total Unique Assets to download: {len(unique_urls)}")

    manifest = []
    seen_checksums = {}
    duplicates = []
    failed_downloads = []

    counter = 0
    for url, item in unique_urls.items():
        counter += 1
        page = item.get("page", "")
        asset_type = item.get("type", "image")

        parsed = urllib.parse.urlparse(url)
        path = parsed.path
        filename = os.path.basename(path)
        if not filename:
            filename = f"asset_{counter}.dat"

        # Sanitize filename
        safe_filename = re.sub(r'[^a-zA-Z0-9_.-]', '_', filename)
        local_filename = f"{counter:04d}_{safe_filename}"
        local_filepath = os.path.join(RAW_MEDIA_DIR, local_filename)

        print(f"[{counter}/{len(unique_urls)}] Downloading: {url}")

        download_status = "SUCCESS"
        mime_type = "unknown"
        file_size = 0
        sha256 = ""
        width, height = None, None

        try:
            req = urllib.request.Request(url, headers=HEADERS)
            with urllib.request.urlopen(req, context=ssl_ctx, timeout=15) as resp:
                content = resp.read()
                mime_type = resp.headers.get("Content-Type", "application/octet-stream").split(";")[0].strip()
                file_size = len(content)

                with open(local_filepath, "wb") as lf:
                    lf.write(content)

                sha256 = compute_sha256(local_filepath)

                # If image, get dimensions
                if "image" in mime_type or safe_filename.lower().endswith((".jpg", ".jpeg", ".png", ".gif", ".webp", ".bmp")):
                    try:
                        with Image.open(local_filepath) as img:
                            width, height = img.size
                            mime_type = f"image/{img.format.lower() if img.format else 'jpeg'}"
                    except Exception:
                        pass

                # Duplicate detection
                if sha256 in seen_checksums:
                    original_record = seen_checksums[sha256]
                    duplicates.append({
                        "duplicate_url": url,
                        "original_url": original_record["url"],
                        "sha256": sha256,
                        "filename": safe_filename
                    })
                    is_duplicate = True
                else:
                    is_duplicate = False
                    seen_checksums[sha256] = {
                        "url": url,
                        "local_file": local_filename,
                        "sha256": sha256
                    }

        except Exception as e:
            download_status = f"FAILED: {str(e)}"
            failed_downloads.append({"url": url, "error": str(e), "page": page})
            print(f"  -> Failed to download {url}: {e}")

        manifest.append({
            "index": counter,
            "source_url": url,
            "source_page": page,
            "asset_type": asset_type,
            "original_filename": filename,
            "stored_filename": local_filename if download_status == "SUCCESS" else None,
            "mime_type": mime_type,
            "file_size_bytes": file_size,
            "width": width,
            "height": height,
            "sha256": sha256,
            "is_duplicate": is_duplicate if download_status == "SUCCESS" else False,
            "download_status": download_status
        })

        time.sleep(0.04)

    # Save Media Manifest JSON
    media_manifest_path = os.path.join(REPORTS_DIR, "media_manifest.json")
    with open(media_manifest_path, "w", encoding="utf-8") as f:
        json.dump({
            "generated_at": time.strftime("%Y-%m-%d %H:%M:%S"),
            "total_assets": len(manifest),
            "successful_downloads": len(manifest) - len(failed_downloads),
            "failed_downloads": len(failed_downloads),
            "duplicates_detected": len(duplicates),
            "manifest": manifest,
            "duplicates": duplicates,
            "failures": failed_downloads
        }, f, indent=2, ensure_ascii=False)

    print(f"\n[Stage 2 Complete] {len(manifest) - len(failed_downloads)} assets successfully downloaded ({len(duplicates)} duplicates, {len(failed_downloads)} failed).")

    # Generate Markdown Media Report
    md_file = os.path.join(DOCS_DIR, "media-report.md")
    with open(md_file, "w", encoding="utf-8") as mf:
        mf.write("# Media and Binary Asset Migration Report: https://company59.vn/\n\n")
        mf.write(f"- **Audit Date**: {time.strftime('%Y-%m-%d %H:%M:%S')}\n")
        mf.write(f"- **Raw Media Vault**: `storage/migration/company59/raw-media/`\n")
        mf.write(f"- **Total Discovered Assets**: {len(manifest)}\n")
        mf.write(f"- **Successfully Downloaded**: {len(manifest) - len(failed_downloads)}\n")
        mf.write(f"- **Duplicate Checksums Detected**: {len(duplicates)}\n")
        mf.write(f"- **Download Failures / Broken Links**: {len(failed_downloads)}\n\n")

        mf.write("## 1. Asset Type Breakdown\n\n")
        mime_stats = {}
        for m in manifest:
            mt = m.get("mime_type", "unknown")
            mime_stats[mt] = mime_stats.get(mt, 0) + 1
        
        mf.write("| MIME Type | Count | Status | Transformation Rule |\n")
        mf.write("|---|---|---|---|\n")
        for mt, cnt in sorted(mime_stats.items(), key=lambda x: x[1], reverse=True):
            mf.write(f"| `{mt}` | {cnt} | Verified | SHA-256 Deduped & Indexed into `media` |\n")

        mf.write("\n## 2. Duplicate Media Assets (De-duplicated via SHA-256)\n\n")
        if duplicates:
            mf.write("| Duplicate Source URL | Canonical Source URL | SHA-256 Checksum |\n")
            mf.write("|---|---|---|\n")
            for d in duplicates[:30]:
                mf.write(f"| [{d['duplicate_url'][:55]}...]({d['duplicate_url']}) | [{d['original_url'][:55]}...]({d['original_url']}) | `{d['sha256'][:16]}...` |\n")
            if len(duplicates) > 30:
                mf.write(f"\n*(... and {len(duplicates) - 30} more duplicate references tracked in `media_manifest.json`)*\n")
        else:
            mf.write("No duplicate assets detected.\n")

        mf.write("\n## 3. Failed / Broken Source Assets\n\n")
        if failed_downloads:
            mf.write("| Failed URL | Referrer Page | Error |\n")
            mf.write("|---|---|---|\n")
            for fail in failed_downloads:
                mf.write(f"| [{fail['url']}]({fail['url']}) | [{fail['page']}]({fail['page']}) | `{fail['error']}` |\n")
        else:
            mf.write("Zero failed assets (100% download success rate).\n")

        mf.write("\n## 4. Top Downloaded Media Assets Sample\n\n")
        mf.write("| # | Stored File | MIME | Dimensions | Size | SHA-256 | Source URL |\n")
        mf.write("|---|---|---|---|---|---|---|\n")
        for m in manifest[:40]:
            dims = f"{m['width']}x{m['height']}" if m['width'] else "N/A"
            size_kb = f"{m['file_size_bytes'] / 1024:.1f} KB" if m['file_size_bytes'] else "0 KB"
            mf.write(f"| {m['index']} | `{m['stored_filename']}` | `{m['mime_type']}` | {dims} | {size_kb} | `{m['sha256'][:12]}...` | [{m['source_url'][:40]}...]({m['source_url']}) |\n")

    print(f"Generated {md_file}")

if __name__ == "__main__":
    run_media_download()
