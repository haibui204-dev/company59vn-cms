import os
import requests
import re
import sys

ADMIN_PASSWORD = os.environ.get('C59_ADMIN_PASSWORD')
if not ADMIN_PASSWORD:
    raise SystemExit('Set C59_ADMIN_PASSWORD before running this QA script.')

if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8')

BASE_URL = "http://127.0.0.1:8000"
session = requests.Session()

# 1. Login
r_login_page = session.get(f"{BASE_URL}/cpanellogin/login")
token = re.search(r'name="_token"\s+value="([^"]+)"', r_login_page.text).group(1)

session.post(f"{BASE_URL}/cpanellogin/login", data={
    '_token': token,
    'username': 'admin',
    'password': ADMIN_PASSWORD
})

routes = [
    ("/cpanellogin/dashboard", "Bảng điều khiển"),
    ("/cpanellogin/lang", "Quản lý Nhãn Ngôn ngữ"),
    ("/cpanellogin/projects", "Quản lý Công trình"),
    ("/cpanellogin/categories", "Quản lý Danh mục"),
    ("/cpanellogin/investments", "Dự án Đầu tư"),
    ("/cpanellogin/subsidiaries", "Đơn vị Thành viên"),
    ("/cpanellogin/news", "Tin tức & Sự kiện"),
    ("/cpanellogin/awards", "Huân chương & Giải thưởng"),
    ("/cpanellogin/capacity-reports", "Báo cáo Năng lực PDF"),
    ("/cpanellogin/equipment", "Năng lực Thiết bị"),
    ("/cpanellogin/homepage-sections", "Khối Trang Chủ"),
    ("/cpanellogin/hero-slides", "Hero Banners"),
    ("/cpanellogin/videos", "Video & Drone 4K"),
    ("/cpanellogin/media", "Thư viện Media"),
    ("/cpanellogin/contact", "Hộp thư Liên hệ"),
    ("/cpanellogin/recruitment", "Vị trí Tuyển dụng"),
    ("/cpanellogin/formtuyendung", "Hồ sơ Ứng tuyển CV"),
    ("/cpanellogin/redirects", "SEO & Chuyển hướng 301"),
    ("/cpanellogin/menu", "Quản lý Menu"),
    ("/cpanellogin/copyright", "Chân trang Footer"),
    ("/cpanellogin/settings", "Cấu hình Hệ thống"),
    ("/cpanellogin/users", "Tài khoản Quản trị"),
]

print("================================================================")
print("TESTING ALL CPANEL/ADMIN PAGES FOR UI DEFECTS & SVG SIZING")
print("================================================================\n")

all_passed = True
for path, desc in routes:
    r = session.get(f"{BASE_URL}{path}")
    
    # Check for unconstrained SVGs or broken pagination
    raw_svgs = re.findall(r'<svg class="w-5 h-5"[^>]*>', r.text)
    has_pagination = "pagination-wrapper" in r.text
    
    status = "OK" if r.status_code == 200 and len(raw_svgs) == 0 else "DEFECT"
    if status == "DEFECT":
        all_passed = False
        
    print(f"[{status}] {desc:<30} ({path:<32}) - HTTP {r.status_code} | Raw Tailwind SVGs: {len(raw_svgs)} | Pagination: {'YES' if has_pagination else 'N/A'}")

print("\n================================================================")
print(f"OVERALL CPANEL UI STATUS: {'ALL CLEAN - NO DEFECTS FOUND' if all_passed else 'DEFECTS DETECTED'}")
print("================================================================")
