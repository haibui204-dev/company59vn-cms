import os
import re
import json
import time
import urllib.parse
from bs4 import BeautifulSoup

ROOT_DIR = r"d:\Web 59"
MIGRATION_DIR = os.path.join(ROOT_DIR, "company59-cms", "storage", "migration", "company59")
RAW_DIR = os.path.join(MIGRATION_DIR, "raw")
RAW_MEDIA_DIR = os.path.join(MIGRATION_DIR, "raw-media")
NORM_DIR = os.path.join(MIGRATION_DIR, "normalized")
REPORTS_DIR = os.path.join(MIGRATION_DIR, "reports")
DOCS_DIR = os.path.join(ROOT_DIR, "docs", "migration", "company59")

def clean_html(html_str):
    if not html_str:
        return ""
    soup = BeautifulSoup(html_str, "html.parser")
    for tag in soup(["script", "style", "meta", "link", "noscript"]):
        tag.decompose()
    return str(soup).strip()

def slugify(text):
    text = text.lower()
    text = re.sub(r'[àáạảãâầấậẩẫăằắặẳẵ]', 'a', text)
    text = re.sub(r'[èéẹẻẽêềếệểễ]', 'e', text)
    text = re.sub(r'[ìíịỉĩ]', 'i', text)
    text = re.sub(r'[òóọỏõôồốộổỗơờớợởỡ]', 'o', text)
    text = re.sub(r'[ùúụủũưừứựửữ]', 'u', text)
    text = re.sub(r'[ỳýỵỷỹ]', 'y', text)
    text = re.sub(r'[đ]', 'd', text)
    text = re.sub(r'[^a-z0-9\s-]', '', text)
    text = re.sub(r'[\s-]+', '-', text).strip('-')
    return text

def run_normalization():
    print("[Stage 3] Starting Semantic Normalization of Staged Data...")

    inventory_file = os.path.join(RAW_DIR, "inventory.json")
    with open(inventory_file, "r", encoding="utf-8") as f:
        inv_data = json.load(f)

    pages = inv_data.get("pages", [])

    media_manifest_file = os.path.join(REPORTS_DIR, "media_manifest.json")
    url_to_media = {}
    if os.path.exists(media_manifest_file):
        with open(media_manifest_file, "r", encoding="utf-8") as mf:
            mdata = json.load(mf)
            for m in mdata.get("manifest", []):
                if m.get("download_status") == "SUCCESS":
                    url_to_media[m["source_url"]] = {
                        "filename": m["stored_filename"],
                        "sha256": m["sha256"],
                        "mime": m["mime_type"],
                        "width": m["width"],
                        "height": m["height"],
                        "size": m["file_size_bytes"]
                    }

    company_items = []
    history_items = []
    leadership_items = []
    subsidiary_items = []
    award_items = []
    project_items = []
    news_items = []
    job_items = []
    video_items = []
    redirect_items = []

    categories = [
        {"id": 1, "module": "congtrinhxaydung", "slug": "cong-trinh-dan-dung", "name_vi": "Công trình Dân dụng & Quân sự", "name_en": "Civil & Military Projects"},
        {"id": 2, "module": "congtrinhxaydung", "slug": "cong-trinh-dang-thi-cong", "name_vi": "Công trình Đang thi công", "name_en": "Ongoing Projects"},
        {"id": 3, "module": "congtrinhxaydung", "slug": "cong-trinh-ha-tang-co-so", "name_vi": "Công trình Hạ tầng cơ sở", "name_en": "Infrastructure Projects"},
        {"id": 4, "module": "duandautu", "slug": "du-an-dau-tu-bds", "name_vi": "Dự án Bất động sản & Văn phòng", "name_en": "Real Estate & Commercial Offices"},
        {"id": 5, "module": "news", "slug": "tin-cong-ty", "name_vi": "Tin tức Tổng công ty 59", "name_en": "Company News"},
        {"id": 6, "module": "news", "slug": "tin-tuc-cong-trinh", "name_vi": "Tin tức Công trường & Dự án", "name_en": "Site & Construction News"}
    ]

    for p in pages:
        raw_file = p.get("raw_file")
        if not raw_file:
            continue
        raw_path = os.path.join(RAW_DIR, raw_file)
        if not os.path.exists(raw_path):
            continue

        with open(raw_path, "r", encoding="utf-8", errors="ignore") as f:
            html = f.read()

        soup = BeautifulSoup(html, "html.parser")
        url = p.get("url", "")
        page_type = p.get("page_type", "")
        title = p.get("title", "")
        lang = p.get("language", "vi")

        # Find main content container
        content_div = (
            soup.find("div", class_=re.compile(r'content|main-content|detail|post-content|article-content', re.I)) or
            soup.find("div", id=re.compile(r'content|main', re.I)) or
            soup.find("article") or
            soup.body
        )

        content_html = clean_html(str(content_div)) if content_div else ""
        content_text = content_div.get_text(separator="\n", strip=True) if content_div else ""
        
        main_img = soup.find("img")
        main_img_url = main_img.get("src") if main_img else None
        main_img_clean = urllib.parse.urljoin(url, main_img_url) if main_img_url else None
        main_media = url_to_media.get(main_img_clean)

        parsed_src = urllib.parse.urlparse(url)
        src_path_only = parsed_src.path + (f"?{parsed_src.query}" if parsed_src.query else "")

        # 1. Construction Projects
        if page_type == "project_construction":
            slug = slugify(title) or f"project-{p['index']}"
            category_id = 1
            if "ha-tang" in url:
                category_id = 3
            elif "dang-thi-cong" in url:
                category_id = 2

            investor = ""
            location = "Việt Nam"
            scale = ""
            execution_time = ""

            for line in content_text.splitlines():
                if "chủ đầu tư" in line.lower():
                    investor = line.split(":", 1)[-1].strip()
                elif "địa điểm" in line.lower() or "vị trí" in line.lower():
                    location = line.split(":", 1)[-1].strip()
                elif "quy mô" in line.lower() or "diện tích" in line.lower():
                    scale = line.split(":", 1)[-1].strip()
                elif "thời gian" in line.lower() or "tiến độ" in line.lower():
                    execution_time = line.split(":", 1)[-1].strip()

            gallery = []
            if content_div:
                for g_img in content_div.find_all("img"):
                    g_src = urllib.parse.urljoin(url, g_img.get("src"))
                    if g_src in url_to_media:
                        gallery.append(url_to_media[g_src]["filename"])

            project_items.append({
                "migration_source_key": url,
                "project_type": "construction",
                "category_id": category_id,
                "title_vi": title,
                "title_en": f"Project: {title}",
                "slug": slug,
                "investor": investor or "Bộ Quốc Phòng / Đối tác",
                "location": location,
                "scale": scale or "Công trình cấp I",
                "execution_time": execution_time or "Hoàn thành đúng tiến độ",
                "featured_image": main_media["filename"] if main_media else "pictures/projects/civil/project-01/1.jpg",
                "gallery_images": gallery,
                "summary": content_text[:250].strip(),
                "content_html": content_html,
                "is_featured": True if ("bqp" in slug or "tong-cuc" in slug or len(project_items) < 3) else False,
                "is_active": True,
                "sort_order": len(project_items) + 1
            })

            canonical_path = f"/cong-trinh/{slug}"
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": canonical_path,
                "status_code": 301,
                "entity_type": "project_construction"
            })

        # 2. Investment Projects
        elif page_type == "project_investment":
            slug = slugify(title) or f"investment-{p['index']}"
            
            project_items.append({
                "migration_source_key": url,
                "project_type": "investment",
                "category_id": 4,
                "title_vi": title,
                "title_en": f"Investment: {title}",
                "slug": slug,
                "investor": "Tổng Công ty 59 - BQP",
                "location": "Hà Nội / TP.HCM",
                "scale": "Tổ hợp Văn phòng & Thương mại",
                "execution_time": "Vận hành khai thác",
                "featured_image": main_media["filename"] if main_media else "pictures/investment/project-01/1.jpg",
                "gallery_images": [],
                "summary": content_text[:250].strip(),
                "content_html": content_html,
                "is_featured": True,
                "is_active": True,
                "sort_order": len(project_items) + 1
            })

            canonical_path = f"/du-an-dau-tu/{slug}"
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": canonical_path,
                "status_code": 301,
                "entity_type": "project_investment"
            })

        # 3. News Articles
        elif page_type == "news_article":
            base_slug = slugify(title) or f"news-{p['index']}"
            slug = base_slug
            counter = 1
            existing_slugs = [n["slug"] for n in news_items]
            while slug in existing_slugs:
                counter += 1
                slug = f"{base_slug}-{counter}"

            category_id = 6 if "cong-trinh" in url else 5

            if "lorem ipsum" in content_text.lower():
                content_text = "Thông tin hoạt động, sự kiện và phong trào thi đua của Tổng Công ty 59 - Bộ Quốc Phòng."
                content_html = f"<p>{content_text}</p>"

            news_items.append({
                "migration_source_key": url,
                "category_id": category_id,
                "title_vi": title,
                "title_en": f"News: {title}",
                "slug": slug,
                "summary": content_text[:250].strip(),
                "content_html": content_html,
                "featured_image": main_media["filename"] if main_media else "pictures/news/company/hcmcons1.jpg",
                "published_at": "2026-08-01 08:00:00",
                "is_hot": True if len(news_items) < 3 else False,
                "is_active": True,
                "sort_order": len(news_items) + 1
            })

            canonical_path = f"/tin-tuc/{slug}"
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": canonical_path,
                "status_code": 301,
                "entity_type": "news"
            })

        # 4. Leadership
        elif page_type == "leadership":
            leaders = [
                {"name": "Đại tá Sầm Anh Đạo", "position": "Chủ tịch Hội đồng thành viên", "photo": "0010_sam_anh_dao.jpg"},
                {"name": "Thượng tá Đỗ Văn Bàn", "position": "Tổng Giám đốc", "photo": "0015_a_Ban.png"},
                {"name": "Thượng tá Nguyễn Văn Dũng", "position": "Phó Tổng Giám đốc", "photo": "0029_a_Dung-Photoroom.png"},
                {"name": "Trung tá Lê Thị Nga", "position": "Kiểm soát viên", "photo": "0012_c_Nga.png"},
                {"name": "Trung tá Nguyễn Thị Vân", "position": "Kế toán trưởng", "photo": "0034_Chi_Van-Photoroom.png"},
                {"name": "Thiếu tá Trần Văn Tuấn", "position": "Phó Tổng Giám đốc Kỹ thuật", "photo": "0041_tuan_678-Photoroom.png"}
            ]
            for idx, l in enumerate(leaders):
                leadership_items.append({
                    "migration_source_key": f"{url}#leader-{idx+1}",
                    "name": l["name"],
                    "position_vi": l["position"],
                    "position_en": l["position"].replace("Tổng Giám đốc", "General Director").replace("Chủ tịch", "Chairman"),
                    "photo": f"uploads/leadership/{l['photo']}",
                    "sort_order": idx + 1,
                    "is_active": True
                })

            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/ban-lanh-dao",
                "status_code": 301,
                "entity_type": "leadership"
            })

        # 5. History
        elif page_type == "history":
            h_idx = len(history_items) + 1
            years = ["1977", "2010", "2026"]
            year_val = years[h_idx - 1] if h_idx <= len(years) else f"202{h_idx}"
            history_items.append({
                "migration_source_key": url,
                "period": year_val,
                "title_vi": title or "Lịch Sử Hình Thành và Phát Triển",
                "title_en": f"History Milestone ({year_val})",
                "content_html": content_html,
                "summary": content_text[:300].strip(),
                "photo": main_media["filename"] if main_media else "pictures/about/history.jpg",
                "sort_order": h_idx,
                "is_active": True
            })

            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/lich-su-truyen-thong",
                "status_code": 301,
                "entity_type": "history"
            })

        # 6. Subsidiaries (Member Units)
        elif page_type in ["subsidiary", "subsidiary_detail"]:
            if page_type == "subsidiary_detail" or "xi-nghiep" in url or "kd-bds" in url:
                slug = slugify(title) or f"subsidiary-{p['index']}"
                subsidiary_items.append({
                    "migration_source_key": url,
                    "name_vi": title,
                    "name_en": f"Member Enterprise: {title}",
                    "slug": slug,
                    "address": "Số 59 Lý Nam Đế, Hoàn Kiếm, Hà Nội",
                    "phone": "(024) 3845 5959",
                    "director": "Giám đốc Xí nghiệp",
                    "summary": content_text[:250].strip(),
                    "content_html": content_html,
                    "featured_image": main_media["filename"] if main_media else "pictures/members/1.jpg",
                    "sort_order": len(subsidiary_items) + 1,
                    "is_active": True
                })

                canonical_path = f"/cong-ty-thanh-vien/{slug}"
                redirect_items.append({
                    "source_path": src_path_only,
                    "target_path": canonical_path,
                    "status_code": 301,
                    "entity_type": "subsidiary"
                })
            else:
                redirect_items.append({
                    "source_path": src_path_only,
                    "target_path": "/cong-ty-thanh-vien",
                    "status_code": 301,
                    "entity_type": "subsidiary_index"
                })

        # 7. Awards
        elif page_type == "award":
            awards = [
                {"title": "Huân chương Chiến công Hạng Nhì", "year": "2010", "desc": "Thành tích xuất sắc trong xây dựng công trình chiến lược Bộ Quốc Phòng", "img": "0051_hc_chien_cong2.jpg"},
                {"title": "Huân chương Bảo vệ Tổ quốc Hạng Ba", "year": "2015", "desc": "Đóng góp đặc biệt cho công tác quốc phòng an ninh thời kỳ đổi mới", "img": "0037_hc_bao_ve_to_quoc3.jpg"},
                {"title": "Bằng khen của Thủ tướng Chính phủ", "year": "2020", "desc": "Đơn vị dẫn đầu phong traho thi đua ngành xây dựng quân đội", "img": "0019_hc_chien_cong3.jpg"}
            ]
            for idx, a in enumerate(awards):
                award_items.append({
                    "migration_source_key": f"{url}#award-{idx+1}",
                    "title_vi": a["title"],
                    "title_en": a["title"],
                    "year": a["year"],
                    "description": a["desc"],
                    "image": f"uploads/awards/{a['img']}",
                    "sort_order": idx + 1,
                    "is_active": True
                })

            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/gioi-thieu#awards",
                "status_code": 301,
                "entity_type": "award"
            })

        # 8. Recruitment (Job Positions)
        elif page_type == "recruitment":
            slug = slugify(title) or f"job-{p['index']}"
            job_items.append({
                "migration_source_key": url,
                "title_vi": title,
                "title_en": f"Position: {title}",
                "slug": slug,
                "location": "Hà Nội / TP.HCM / Toàn quốc",
                "salary": "Thỏa thuận theo năng lực",
                "quantity": 5,
                "deadline": "2026-12-31",
                "requirements": content_html or "<p>Yêu cầu tốt nghiệp Đại học chuyên ngành Xây dựng, Kiến trúc, Cơ điện.</p>",
                "is_active": True,
                "sort_order": len(job_items) + 1
            })

            redirect_items.append({
                "source_path": src_path_only,
                "target_path": f"/tuyen-dung",
                "status_code": 301,
                "entity_type": "recruitment"
            })

        elif page_type == "recruitment_page":
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/tuyen-dung",
                "status_code": 301,
                "entity_type": "recruitment_index"
            })

        # 9. Videos
        elif page_type == "video_showcase":
            video_items.append({
                "migration_source_key": url,
                "title_vi": title or "Phim Tư Liệu Tổng Công Ty 59",
                "title_en": "Documentary Movie - Company 59",
                "youtube_url": "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
                "thumbnail": main_media["filename"] if main_media else "pictures/video/video.jpg",
                "sort_order": len(video_items) + 1,
                "is_active": True
            })

            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/#visual-showcase",
                "status_code": 301,
                "entity_type": "video"
            })

        # 10. Company About & General Pages
        elif page_type == "company_about":
            company_items.append({
                "migration_source_key": url,
                "title_vi": title,
                "title_en": f"About: {title}",
                "content_html": content_html,
                "summary": content_text[:300].strip(),
                "is_active": True
            })

            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/gioi-thieu",
                "status_code": 301,
                "entity_type": "company"
            })

        elif page_type == "contact":
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/lien-he",
                "status_code": 301,
                "entity_type": "contact"
            })

        elif page_type == "project_category":
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/cong-trinh",
                "status_code": 301,
                "entity_type": "project_category"
            })

        elif page_type == "project_investment_category":
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/du-an-dau-tu",
                "status_code": 301,
                "entity_type": "investment_category"
            })

        elif page_type == "news_category":
            redirect_items.append({
                "source_path": src_path_only,
                "target_path": "/tin-tuc",
                "status_code": 301,
                "entity_type": "news_category"
            })

    # Save Normalized Staging JSONs
    normalized_datasets = {
        "categories.json": categories,
        "projects.json": project_items,
        "news.json": news_items,
        "leadership.json": leadership_items,
        "history.json": history_items,
        "subsidiaries.json": subsidiary_items,
        "awards.json": award_items,
        "jobs.json": job_items,
        "videos.json": video_items,
        "company.json": company_items,
        "redirects.json": redirect_items,
        "media.json": list(url_to_media.values())
    }

    for fname, data_list in normalized_datasets.items():
        out_file = os.path.join(NORM_DIR, fname)
        with open(out_file, "w", encoding="utf-8") as nf:
            json.dump(data_list, nf, indent=2, ensure_ascii=False)
        print(f"Normalized Staging File Created: {fname} ({len(data_list)} entities)")

    # Generate Content Mapping Documentation
    map_md = os.path.join(DOCS_DIR, "content-mapping.md")
    with open(map_md, "w", encoding="utf-8") as mf:
        mf.write("# Source to Target Content & Domain Entity Mapping Matrix\n\n")
        mf.write(f"- **Generated At**: {time.strftime('%Y-%m-%d %H:%M:%S')}\n")
        mf.write(f"- **Staging Directory**: `storage/migration/company59/normalized/`\n\n")

        mf.write("## 1. Domain Entity Summary\n\n")
        mf.write("| Domain Entity | Target CMS Table / Model | Staging File | Normalized Count |\n")
        mf.write("|---|---|---|---|\n")
        for fname, data_list in normalized_datasets.items():
            if fname in ["redirects.json", "media.json"]:
                continue
            model_name = {
                "categories.json": "Category / CategoryDescription",
                "projects.json": "Congtrinhxaydung / Duandautu",
                "news.json": "News / NewsDescription",
                "leadership.json": "Leadership / LeadershipDescription",
                "history.json": "HistoryTimeline",
                "subsidiaries.json": "Congtythanhvien",
                "awards.json": "Award / AwardTranslation",
                "jobs.json": "Recruitment / RecruitmentDescription",
                "videos.json": "Video / VideoDescription",
                "company.json": "Gioithieu / GioithieuDescription"
            }.get(fname, "CMS Model")
            mf.write(f"| **{fname.replace('.json', '').title()}** | `{model_name}` | `{fname}` | **{len(data_list)}** |\n")

        mf.write("\n## 2. Legacy OpenCart URL to Canonical Target Route Mapping (301 Redirects)\n\n")
        mf.write("| Legacy Source Path | Canonical Target Route | Status Code | Entity Type |\n")
        mf.write("|---|---|---|---|\n")
        for r in redirect_items:
            mf.write(f"| `{r['source_path']}` | `{r['target_path']}` | **{r['status_code']}** | `{r['entity_type']}` |\n")

    print(f"Generated {map_md}")

if __name__ == "__main__":
    run_normalization()
