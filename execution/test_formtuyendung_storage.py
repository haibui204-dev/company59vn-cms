import os
import requests
import re

ADMIN_PASSWORD = os.environ.get('C59_ADMIN_PASSWORD')
if not ADMIN_PASSWORD:
    raise SystemExit('Set C59_ADMIN_PASSWORD before running this QA script.')

session = requests.Session()

# 1. Login to admin
r_login = session.get('http://127.0.0.1:8000/cpanellogin/login')
token = re.search(r'name="_token"\s+value="([^"]+)"', r_login.text).group(1)

session.post('http://127.0.0.1:8000/cpanellogin/login', data={
    '_token': token,
    'username': 'admin',
    'password': ADMIN_PASSWORD
})

# 2. Upload a candidate CV via public site
with open("d:/Web 59/.tmp/dummy_cv.pdf", "wb") as f:
    f.write(b"%PDF-1.4 TEST CV FILE CONTENT FOR FORM TUYEN DUNG STORAGE VERIFICATION")

r_public = session.get('http://127.0.0.1:8000/tuyen-dung')
# Search for CSRF token
csrf_match = re.search(r'name="_token"\s+value="([^"]+)"', r_public.text)
token_pub = csrf_match.group(1) if csrf_match else token

with open("d:/Web 59/.tmp/dummy_cv.pdf", "rb") as f_cv:
    r_apply = session.post('http://127.0.0.1:8000/tuyen-dung/nop-ho-so', data={
        '_token': token_pub,
        'fullname': 'Pham Van Test Live',
        'email': 'phamvantest@company59.vn',
        'phone': '0912345678',
        'recruitment_id': 1,
    }, files={'cv_file': ('pham_van_cv.pdf', f_cv, 'application/pdf')}, allow_redirects=False)

print("Public Application Submit Status:", r_apply.status_code)

# 3. View cPanel formtuyendung list
r_idx = session.get('http://127.0.0.1:8000/cpanellogin/formtuyendung')
print("Admin Form Tuyendung Index Status:", r_idx.status_code)

# Find first download link
dl_match = re.search(r'/cpanellogin/formtuyendung/download/(\d+)', r_idx.text)
if dl_match:
    target_id = dl_match.group(1)
    print(f"Testing download for application ID: {target_id}")
    
    # Download the CV
    r_dl = session.get(f'http://127.0.0.1:8000/cpanellogin/formtuyendung/download/{target_id}')
    print("Download Status Code:", r_dl.status_code)
    print("Downloaded Content Type:", r_dl.headers.get('Content-Type'))
    print("Downloaded Bytes:", len(r_dl.content))
    print("Content Preview:", r_dl.content[:40])
    
    # Delete application
    token_del = re.search(r'name="_token"\s+value="([^"]+)"', r_idx.text).group(1)
    r_del = session.post(f'http://127.0.0.1:8000/cpanellogin/formtuyendung/{target_id}', data={
        '_token': token_del,
        '_method': 'DELETE'
    }, allow_redirects=False)
    print("Delete Status Code:", r_del.status_code)
    print("Delete Redirect URL:", r_del.headers.get('Location'))
