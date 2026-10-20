import os
import re
import json
import time
import urllib.parse
import urllib.request
import ssl
from collections import deque
from bs4 import BeautifulSoup

BASE_URL = "https://company59.vn"
BASE_DOMAIN = "company59.vn"

ROOT_DIR = r"d:\Web 59"
MIGRATION_DIR = os.path.join(ROOT_DIR, "company59-cms", "storage", "migration", "company59")
RAW_DIR = os.path.join(MIGRATION_DIR, "raw")
RAW_MEDIA_DIR = os.path.join(MIGRATION_DIR, "raw-media")
NORM_DIR = os.path.join(MIGRATION_DIR, "normalized")
REPORTS_DIR = os.path.join(MIGRATION_DIR, "reports")
LOGS_DIR = os.path.join(MIGRATION_DIR, "logs")
DOCS_DIR = os.path.join(ROOT_DIR, "docs", "migration", "company59")

for d in [MIGRATION_DIR, RAW_DIR, RAW_MEDIA_DIR, NORM_DIR, REPORTS_DIR, LOGS_DIR, DOCS_DIR]:
    os.makedirs(d, exist_ok=True)

ssl_ctx = ssl.create_default_context()
ssl_ctx.check_hostname = False
ssl_ctx.verify_mode = ssl.CERT_NONE

HEADERS = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}

def safe_url_encode(url):
    if not url:
        return None
    parsed = urllib.parse.urlparse(url)
    encoded_path = urllib.parse.quote(parsed.path, safe="/:@&=+$,-_.!~*'()")
    encoded_query = urllib.parse.quote(parsed.query, safe="/:@&=+$,-_.!~*'()")
    return urllib.parse.urlunparse((parsed.scheme, parsed.netloc, encoded_path, parsed.params, encoded_query, ""))

def clean_url(url, current_url=BASE_URL):
    if not url:
        return None
    url = url.strip()
    if url.startswith("javascript:") or url.startswith("mailto:") or url.startswith("tel:") or url.startswith("#"):
        return None
    
    try:
        full = urllib.parse.urljoin(current_url, url)
        full = safe_url_encode(full)
        parsed = urllib.parse.urlparse(full)
        
        if parsed.netloc not in [BASE_DOMAIN, f"www.{BASE_DOMAIN}", "http://" + BASE_DOMAIN]:
            return None
        
        # Remove fragment
        cleaned = urllib.parse.urlunparse((parsed.scheme, parsed.netloc, parsed.path, parsed.params, parsed.query, ""))
        return cleaned
    except Exception:
        return None

def classify_page(url, soup):
    path = urllib.parse.urlparse(url).path.lower()
    query = urllib.parse.urlparse(url).query.lower()
    text = soup.get_text(separator=" ", strip=True).lower() if soup else ""
    title = soup.title.string.strip() if (soup and soup.title and soup.title.string) else ""
    
    if path in ["", "/", "/index.php"] and not query:
        return "homepage", "KEEP"

    if "view-video" in path or "phim-tu-lieu" in path or "video" in path:
        return "video_showcase", "KEEP"

    if "ban-lanh-dao" in path or "leadership" in query:
        return "leadership", "KEEP"
        
    if "lich-su" in path or "truyen-thong" in path or "history" in query:
        return "history", "KEEP"
        
    if "cong-ty-thanh-vien" in path or "subsidiary" in query:
        if path.count('/') >= 2:
            return "subsidiary_detail", "KEEP"
        return "subsidiary", "KEEP"

    if "giai-thuong" in path or "huan-chuong" in path or "award" in query or "khen-thuong" in path:
        return "award", "KEEP"

    if "du-an-dau-tu" in path or "route=duandautu" in query:
        if path.endswith("du-an-dau-tu.html") or not path.endswith(".html"):
            return "project_investment_category", "KEEP"
        return "project_investment", "KEEP"

    if "cong-trinh-xay-dung" in path or "route=congtrinhxaydung" in query:
        if path.endswith("cong-trinh-xay-dung.html") or path.endswith("cong-trinh-dan-dung.html") or path.endswith("cong-trinh-dang-thi-cong.html") or path.endswith("cong-trinh-ha-tang-co-so.html"):
            return "project_category", "KEEP"
        return "project_construction", "KEEP"
        
    if "tin-tuc" in path or "route=news" in query:
        if path.endswith("tin-tuc.html") or path.endswith("tin-cong-ty.html") or path.endswith("tin-tuc-cong-trinh.html"):
            return "news_category", "KEEP"
        if "lorem-ipsum" in path or "lorem-ipsum" in text:
            return "news_article", "CLEAN"
        return "news_article", "KEEP"
        
    if "tuyen-dung" in path or "recruitment" in query or "career" in path:
        if path.endswith("tuyen-dung.html") or path.endswith("moi-truong-lam-viec.html") or path.endswith("qui-che-tuyen-dung.html") or path.endswith("vi-tri-tuyen-dung.html"):
            return "recruitment_page", "KEEP"
        if "lorem-ipsum" in path:
            return "recruitment", "CLEAN"
        return "recruitment", "KEEP"
        
    if "lien-he" in path or "contact" in query or "information/contact" in query:
        return "contact", "KEEP"
        
    if "gioi-thieu" in path or "information" in query or "about" in path:
        return "company_about", "KEEP"

    if "tim-kiem" in path or "search" in query:
        return "search", "SKIP"
        
    return "general_page", "KEEP"

def detect_language(url, soup):
    query = urllib.parse.urlparse(url).query.lower()
    if "lang=en" in query or "language=en" in query or "/en/" in url:
        return "en"
    if soup:
        html_tag = soup.find("html")
        if html_tag and html_tag.get("lang") and "en" in html_tag.get("lang").lower():
            return "en"
    return "vi"

def run_discovery():
    print(f"[Stage 1] Starting Comprehensive Discovery Crawl on {BASE_URL}...")
    
    queue = deque()
    visited = set()
    inventory = []
    discovered_media = set()
    discovered_docs = set()
    discovered_videos = set()
    
    # Seeds
    seed_urls = [
        f"{BASE_URL}/",
        f"{BASE_URL}/index.php?route=common/home",
        f"{BASE_URL}/gioi-thieu.html",
        f"{BASE_URL}/gioi-thieu/lich-su-hinh-thanh-va-phat-trien.html",
        f"{BASE_URL}/gioi-thieu/gia-tri-cot-loi.html",
        f"{BASE_URL}/gioi-thieu/linh-vuc-hoat-dong.html",
        f"{BASE_URL}/gioi-thieu/chinh-sach-chat-luong.html",
        f"{BASE_URL}/gioi-thieu/so-do-to-chuc.html",
        f"{BASE_URL}/gioi-thieu/ban-lanh-dao.html",
        f"{BASE_URL}/gioi-thieu/giai-thuong.html",
        f"{BASE_URL}/gioi-thieu/phim-tu-lieu.html",
        f"{BASE_URL}/cong-ty-thanh-vien.html",
        f"{BASE_URL}/cong-trinh-xay-dung.html",
        f"{BASE_URL}/cong-trinh-xay-dung/cong-trinh-dan-dung.html",
        f"{BASE_URL}/cong-trinh-xay-dung/cong-trinh-dang-thi-cong.html",
        f"{BASE_URL}/cong-trinh-xay-dung/cong-trinh-ha-tang-co-so.html",
        f"{BASE_URL}/du-an-dau-tu.html",
        f"{BASE_URL}/tin-tuc.html",
        f"{BASE_URL}/tin-tuc/tin-cong-ty.html",
        f"{BASE_URL}/tin-tuc/tin-tuc-cong-trinh.html",
        f"{BASE_URL}/tuyen-dung.html",
        f"{BASE_URL}/tuyen-dung/moi-truong-lam-viec.html",
        f"{BASE_URL}/tuyen-dung/vi-tri-tuyen-dung.html",
        f"{BASE_URL}/tuyen-dung/qui-che-tuyen-dung.html",
        f"{BASE_URL}/lien-he.html",
        f"{BASE_URL}/so-do-trang.html"
    ]
    
    # Also probe IDs 1..50 for OpenCart standard controllers
    for info_id in range(1, 30):
        seed_urls.append(f"{BASE_URL}/index.php?route=information/information&information_id={info_id}")
    for video_id in [32, 33, 46]:
        seed_urls.append(f"{BASE_URL}/view-video.html?gioithieu_id={video_id}")

    for s in seed_urls:
        s_clean = clean_url(s)
        if s_clean and s_clean not in visited:
            queue.append(s_clean)

    page_counter = 0
    while queue and page_counter < 500:
        current_url = queue.popleft()
        if current_url in visited:
            continue
        visited.add(current_url)
        page_counter += 1
        
        print(f"[{page_counter}] Crawling: {current_url}")
        
        try:
            req = urllib.request.Request(current_url, headers=HEADERS)
            with urllib.request.urlopen(req, context=ssl_ctx, timeout=12) as response:
                content_type = response.headers.get("Content-Type", "")
                final_url = response.geturl()
                
                # If binary/image/pdf, skip HTML parsing
                if "text/html" not in content_type:
                    continue
                
                raw_bytes = response.read()
                html_text = raw_bytes.decode("utf-8", errors="ignore")
                soup = BeautifulSoup(html_text, "html.parser")
                
                # Save raw HTML
                url_hash = str(abs(hash(current_url)))[:12]
                raw_filename = f"raw_page_{page_counter}_{url_hash}.html"
                with open(os.path.join(RAW_DIR, raw_filename), "w", encoding="utf-8") as rf:
                    rf.write(html_text)

                # Title
                title = ""
                if soup.title and soup.title.string:
                    title = soup.title.string.strip()
                elif soup.find("h1"):
                    title = soup.find("h1").get_text(strip=True)
                
                page_type, migration_status = classify_page(current_url, soup)
                lang = detect_language(current_url, soup)
                
                # Collect Media & Docs
                images = []
                for img in soup.find_all("img"):
                    src = img.get("src")
                    if src:
                        full_src = clean_url(src, current_url)
                        if full_src:
                            images.append(full_src)
                            discovered_media.add((full_src, current_url, "image"))
                            
                docs = []
                for a in soup.find_all("a", href=True):
                    href = a.get("href")
                    full_href = clean_url(href, current_url)
                    if full_href:
                        ext = os.path.splitext(urllib.parse.urlparse(full_href).path)[1].lower()
                        if ext in [".pdf", ".doc", ".docx", ".xls", ".xlsx", ".zip", ".rar"]:
                            docs.append(full_href)
                            discovered_docs.add((full_href, current_url, "document"))
                        elif full_href not in visited and full_href.startswith(BASE_URL):
                            queue.append(full_href)

                videos = []
                for iframe in soup.find_all("iframe"):
                    isrc = iframe.get("src", "")
                    if "youtube" in isrc or "vimeo" in isrc or "youtu.be" in isrc:
                        videos.append(isrc)
                        discovered_videos.add((isrc, current_url, "video"))
                        
                for vid in soup.find_all("video"):
                    vsrc = vid.get("src") or (vid.find("source") and vid.find("source").get("src"))
                    if vsrc:
                        full_vsrc = clean_url(vsrc, current_url)
                        if full_vsrc:
                            videos.append(full_vsrc)
                            discovered_videos.add((full_vsrc, current_url, "video"))

                record = {
                    "index": page_counter,
                    "url": current_url,
                    "final_url": final_url,
                    "raw_file": raw_filename,
                    "title": title,
                    "page_type": page_type,
                    "language": lang,
                    "content_type": content_type,
                    "image_count": len(images),
                    "document_count": len(docs),
                    "video_count": len(videos),
                    "images": images,
                    "documents": docs,
                    "videos": videos,
                    "migration_status": migration_status
                }
                inventory.append(record)
                
        except Exception as e:
            print(f"  -> Error fetching {current_url}: {e}")
            inventory.append({
                "index": page_counter,
                "url": current_url,
                "title": "ERROR / 404",
                "page_type": "error",
                "language": "unknown",
                "content_type": "error",
                "image_count": 0,
                "document_count": 0,
                "video_count": 0,
                "migration_status": f"SKIP: {str(e)[:50]}"
            })
            
        time.sleep(0.08)

    # Save Inventory JSON
    inventory_file = os.path.join(RAW_DIR, "inventory.json")
    with open(inventory_file, "w", encoding="utf-8") as f:
        json.dump({
            "generated_at": time.strftime("%Y-%m-%d %H:%M:%S"),
            "total_pages": len(inventory),
            "total_media_discovered": len(discovered_media),
            "total_docs_discovered": len(discovered_docs),
            "total_videos_discovered": len(discovered_videos),
            "pages": inventory,
            "media_catalog": [{"url": m[0], "page": m[1], "type": m[2]} for m in discovered_media],
            "doc_catalog": [{"url": d[0], "page": d[1], "type": d[2]} for d in discovered_docs],
            "video_catalog": [{"url": v[0], "page": v[1], "type": v[2]} for v in discovered_videos]
        }, f, indent=2, ensure_ascii=False)
        
    print(f"\n[Stage 1 Complete] Discovered {len(inventory)} pages, {len(discovered_media)} media assets, {len(discovered_docs)} documents, {len(discovered_videos)} videos.")

    # Generate Markdown Source Inventory Report
    md_file = os.path.join(DOCS_DIR, "source-inventory.md")
    with open(md_file, "w", encoding="utf-8") as mf:
        mf.write("# Source Website Inventory Report: https://company59.vn/\n\n")
        mf.write(f"- **Audit Date**: {time.strftime('%Y-%m-%d %H:%M:%S')}\n")
        mf.write(f"- **Base Source**: `https://company59.vn/` (Read-Only Legacy OpenCart)\n")
        mf.write(f"- **Total Discovered Pages**: {len(inventory)}\n")
        mf.write(f"- **Total Discovered Media Assets**: {len(discovered_media)}\n")
        mf.write(f"- **Total Discovered Documents**: {len(discovered_docs)}\n")
        mf.write(f"- **Total Discovered Videos**: {len(discovered_videos)}\n\n")
        
        mf.write("## 1. Domain & Content Type Distribution\n\n")
        type_counts = {}
        for p in inventory:
            t = p.get("page_type", "unknown")
            type_counts[t] = type_counts.get(t, 0) + 1
        
        mf.write("| Content Domain / Entity | Discovered Count | Action | Target CMS Model |\n")
        mf.write("|---|---|---|---|\n")
        for pt, cnt in sorted(type_counts.items(), key=lambda x: x[1], reverse=True):
            action = "KEEP" if "error" not in pt else "SKIP"
            target_model = {
                "homepage": "Home Controlled Sections",
                "project_construction": "Congtrinhxaydung / Project",
                "project_investment": "Duandautu / Investment",
                "project_category": "Category (congtrinhxaydung)",
                "project_investment_category": "Category (duandautu)",
                "news_article": "News / NewsArticle",
                "news_category": "Category (news)",
                "company_about": "Gioithieu / Company",
                "leadership": "Leadership",
                "history": "HistoryTimeline",
                "subsidiary": "Congtythanhvien / Subsidiary",
                "award": "Award",
                "video_showcase": "Video",
                "recruitment": "Recruitment / JobPosition",
                "contact": "ContactLocation / Settings",
                "search": "Frontend Search",
                "error": "Redirect or 404"
            }.get(pt, "CMS Entity")
            mf.write(f"| `{pt}` | {cnt} | **{action}** | `{target_model}` |\n")

        mf.write("\n## 2. Complete Discovered URL Manifest\n\n")
        mf.write("| # | Source URL | Page Type | Title | Lang | Images | Docs | Videos | Status |\n")
        mf.write("|---|---|---|---|---|---|---|---|---|\n")
        for p in inventory:
            title_escaped = (p.get("title") or "").replace("|", "-")[:45]
            url = p.get("url", "")
            mf.write(f"| {p.get('index')} | [{url}]({url}) | `{p.get('page_type')}` | {title_escaped} | `{p.get('language')}` | {p.get('image_count')} | {p.get('document_count')} | {p.get('video_count')} | **{p.get('migration_status')}** |\n")

    print(f"Generated {md_file}")

if __name__ == "__main__":
    run_discovery()
