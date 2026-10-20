import os
import requests
import json
import re

BASE_URL = "http://127.0.0.1:8000"
ADMIN_PASSWORD = os.environ.get('C59_ADMIN_PASSWORD')
if not ADMIN_PASSWORD:
    raise SystemExit("Set C59_ADMIN_PASSWORD before running this QA script.")
results = {
    "public_website": [],
    "cms_admin": [],
    "api_v1": [],
    "summary": {"total": 0, "passed": 0, "failed": 0}
}

session = requests.Session()

def log_test(category, test_name, status, status_code, details=""):
    results["summary"]["total"] += 1
    if status == "PASSED":
        results["summary"]["passed"] += 1
    else:
        results["summary"]["failed"] += 1
    
    results[category].append({
        "name": test_name,
        "status": status,
        "status_code": status_code,
        "details": details
    })
    print(f"[{status}] {category.upper()} :: {test_name} (HTTP {status_code}) - {details}")

print("================================================================")
print("STARTING RELEASE QA COMPREHENSIVE ENDPOINT AUDIT")
print(f"Target: {BASE_URL}")
print("================================================================\n")

# 1. PUBLIC WEBSITE
print("--- 1. Testing Public Website ---")
public_endpoints = [
    ("/", 200, "Homepage"),
    ("/?lang=en", 200, "English Localized Homepage"),
    ("/?lang=vi", 200, "Vietnamese Localized Homepage"),
    ("/gioi-thieu", 200, "About Company"),
    ("/lich-su-truyen-thong", 200, "History Milestones"),
    ("/ban-lanh-dao", 200, "Leadership Command"),
    ("/bao-cao-nang-luc", 200, "Capacity Reports"),
    ("/nang-luc-thiet-bi", 200, "Equipment Fleet"),
    ("/cong-trinh", 200, "Projects Listing"),
    ("/cong-trinh/2", 200, "Project Detail Record (ID 2)"),
    ("/du-an-dau-tu", 200, "Investments Listing"),
    ("/cong-ty-thanh-vien", 200, "Subsidiaries Listing"),
    ("/tin-tuc", 200, "News & PR Listing"),
    ("/tuyen-dung", 200, "Careers Listing"),
    ("/lien-he", 200, "Contact Page"),
    ("/tim-kiem?q=BQP", 200, "Search Endpoint"),
    ("/gioi-thieu.html", 301, "301 Redirect from legacy .html"),
    ("/cong-trinh-xay-dung.html", 301, "301 Redirect from legacy projects .html"),
    ("/tin-tuc.html", 301, "301 Redirect from legacy news .html"),
    ("/tuyen-dung.html", 301, "301 Redirect from legacy careers .html"),
    ("/non-existent-page-xyz", 404, "404 Not Found Fallback"),
]

for path, expected_code, desc in public_endpoints:
    try:
        r = requests.get(f"{BASE_URL}{path}", allow_redirects=False, timeout=5)
        status = "PASSED" if r.status_code == expected_code else "FAILED"
        details = f"Expected {expected_code}, got {r.status_code}"
        if r.status_code == 301:
            details += f" -> Redirect target: {r.headers.get('Location', 'None')}"
        log_test("public_website", desc, status, r.status_code, details)
    except Exception as e:
        log_test("public_website", desc, "FAILED", 0, str(e))

# 2. CMS ADMIN PANEL
print("\n--- 2. Testing CMS Admin Panel ---")
try:
    # GET Login Page
    r_login_page = session.get(f"{BASE_URL}/cpanellogin/login", timeout=5)
    log_test("cms_admin", "View Login Page", "PASSED" if r_login_page.status_code == 200 else "FAILED", r_login_page.status_code)

    # Extract CSRF token
    token_match = re.search(r'name="_token"\s+value="([^"]+)"', r_login_page.text)
    csrf_token = token_match.group(1) if token_match else ""

    # POST Login
    login_data = {
        "_token": csrf_token,
        "username": "admin",
        "password": ADMIN_PASSWORD
    }
    r_login = session.post(f"{BASE_URL}/cpanellogin/login", data=login_data, allow_redirects=False, timeout=5)
    log_test("cms_admin", "Admin Authentication", "PASSED" if r_login.status_code == 302 else "FAILED", r_login.status_code, f"Location: {r_login.headers.get('Location')}")

    # Protected CMS Routes
    cms_routes = [
        ("/cpanellogin/dashboard", 200, "Dashboard"),
        ("/cpanellogin/projects", 200, "Projects Management"),
        ("/cpanellogin/categories", 200, "Categories Management"),
        ("/cpanellogin/investments", 200, "Investments Management"),
        ("/cpanellogin/subsidiaries", 200, "Subsidiaries Management"),
        ("/cpanellogin/news", 200, "News Management"),
        ("/cpanellogin/awards", 200, "Awards & Orders Management"),
        ("/cpanellogin/capacity-reports", 200, "Capacity Reports Management"),
        ("/cpanellogin/equipment", 200, "Equipment Management"),
        ("/cpanellogin/homepage-sections", 200, "Controlled Homepage Sections"),
        ("/cpanellogin/hero-slides", 200, "Hero Slide Banners"),
        ("/cpanellogin/videos", 200, "Video 4K Showcase"),
        ("/cpanellogin/media", 200, "Media Asset Library"),
        ("/cpanellogin/contact", 200, "Contact Messages Inbox"),
        ("/cpanellogin/recruitment", 200, "Recruitment Vacancies"),
        ("/cpanellogin/formtuyendung", 200, "CV Applications Vault"),
        ("/cpanellogin/redirects", 200, "SEO 301 Redirect Rules"),
        ("/cpanellogin/settings", 200, "System Settings"),
        ("/cpanellogin/users", 200, "Admin Users & RBAC"),
    ]

    for path, expected_code, desc in cms_routes:
        r = session.get(f"{BASE_URL}{path}", allow_redirects=False, timeout=5)
        status = "PASSED" if r.status_code == expected_code else "FAILED"
        log_test("cms_admin", desc, status, r.status_code, f"Expected {expected_code}")

    # Extract new post-login CSRF token from dashboard
    r_dash = session.get(f"{BASE_URL}/cpanellogin/dashboard", timeout=5)
    token_match2 = re.search(r'name="_token"\s+value="([^"]+)"', r_dash.text)
    csrf_token2 = token_match2.group(1) if token_match2 else ""

    # Logout
    r_logout = session.post(f"{BASE_URL}/cpanellogin/logout", data={"_token": csrf_token2}, allow_redirects=False, timeout=5)
    log_test("cms_admin", "Admin Logout", "PASSED" if r_logout.status_code == 302 else "FAILED", r_logout.status_code, f"Location: {r_logout.headers.get('Location')}")

except Exception as e:
    log_test("cms_admin", "CMS Testing Suite", "FAILED", 0, str(e))

# 3. API V1
print("\n--- 3. Testing REST API v1 ---")
api_endpoints = [
    ("/api/v1/health", 200, "API Health Check"),
    ("/api/v1/config", 200, "Public System Config"),
    ("/api/v1/projects", 200, "Projects Listing & Pagination"),
    ("/api/v1/projects?category_id=1", 200, "Projects Filter by Category"),
    ("/api/v1/projects/2", 200, "Project Detail Record (ID 2)"),
    ("/api/v1/projects/999999", 404, "Project 404 Not Found Envelope"),
    ("/api/v1/news", 200, "News Listing"),
    ("/api/v1/careers", 200, "Job Positions Listing"),
]

for path, expected_code, desc in api_endpoints:
    try:
        r = requests.get(f"{BASE_URL}{path}", headers={"Accept": "application/json"}, timeout=5)
        try:
            data = json.loads(r.content.decode("utf-8-sig"))
        except Exception:
            data = {}
        
        is_envelope = "success" in data and "meta" in data and "data" in data
        status = "PASSED" if (r.status_code == expected_code and is_envelope) else "FAILED"
        details = f"Expected {expected_code}, got {r.status_code}. Envelope: {'VALID' if is_envelope else 'INVALID'}"
        log_test("api_v1", desc, status, r.status_code, details)
    except Exception as e:
        log_test("api_v1", desc, "FAILED", 0, str(e))

# Test Contact Validation Error (422)
try:
    r_val = requests.post(f"{BASE_URL}/api/v1/contact", json={"fullname": "", "email": "invalid-email"}, headers={"Accept": "application/json"}, timeout=5)
    try:
        data_val = json.loads(r_val.content.decode("utf-8-sig"))
    except Exception:
        data_val = {}
    
    is_422 = r_val.status_code == 422 and data_val.get("success") is False and "error" in data_val
    log_test("api_v1", "Validation Error 422 Response Envelope", "PASSED" if is_422 else "FAILED", r_val.status_code, f"Error Code: {data_val.get('error', {}).get('code')}")
except Exception as e:
    log_test("api_v1", "Validation Error 422 Response Envelope", "FAILED", 0, str(e))

# Save QA report JSON
with open("d:/Web 59/.tmp/qa_raw_results.json", "w", encoding="utf-8") as f:
    json.dump(results, f, ensure_ascii=False, indent=2)

print("\n================================================================")
print(f"QA EXECUTION COMPLETE: {results['summary']['passed']}/{results['summary']['total']} PASSED ({results['summary']['failed']} failed)")
print("================================================================")
