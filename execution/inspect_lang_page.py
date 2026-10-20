import os
import requests
import re

admin_password = os.environ.get('C59_ADMIN_PASSWORD')
if not admin_password:
    raise SystemExit('Set C59_ADMIN_PASSWORD before running this QA script.')

session = requests.Session()
r_login_page = session.get('http://127.0.0.1:8000/cpanellogin/login')
token = re.search(r'name="_token"\s+value="([^"]+)"', r_login_page.text).group(1)

session.post('http://127.0.0.1:8000/cpanellogin/login', data={
    '_token': token,
    'username': 'admin',
    'password': admin_password
})

r_lang = session.get('http://127.0.0.1:8000/cpanellogin/lang')
print("Status Code:", r_lang.status_code)

nav = re.search(r'<nav class="pagination-wrapper"[^>]*>.*?</nav>', r_lang.text, re.DOTALL)
if nav:
    print("\n--- NEW CLEAN PAGINATION COMPONENT ---")
    print(nav.group(0))
else:
    print("\nNo pagination-wrapper found.")
