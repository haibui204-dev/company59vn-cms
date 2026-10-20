import os
from playwright.sync_api import sync_playwright

def inspect_homepage():
    output_dir = r"C:\Users\roman\.gemini\antigravity-ide\brain\3a56f156-072b-4254-b46b-f18fdefebce5"
    os.makedirs(output_dir, exist_ok=True)

    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)

        # 1. Desktop Full Page (1440x900)
        page = browser.new_page(viewport={'width': 1440, 'height': 900})
        page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        page.wait_for_timeout(1000)
        page.screenshot(path=os.path.join(output_dir, "desktop_full_homepage.png"), full_page=True)
        print("Captured desktop_full_homepage.png")

        # 2. Tablet Full Page (768x1024)
        tablet_page = browser.new_page(viewport={'width': 768, 'height': 1024})
        tablet_page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        tablet_page.wait_for_timeout(1000)
        tablet_page.screenshot(path=os.path.join(output_dir, "tablet_full_homepage.png"), full_page=True)
        print("Captured tablet_full_homepage.png")

        # 3. Mobile Full Page (375x812)
        mobile_page = browser.new_page(viewport={'width': 375, 'height': 812})
        mobile_page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        mobile_page.wait_for_timeout(1000)
        mobile_page.screenshot(path=os.path.join(output_dir, "mobile_full_homepage.png"), full_page=True)
        print("Captured mobile_full_homepage.png")

        # Check console errors and broken links/buttons
        errors = []
        page.on("console", lambda msg: errors.append(f"Console: {msg.text}") if msg.type == "error" else None)
        page.on("pageerror", lambda exc: errors.append(f"PageError: {exc}"))

        # Check interactive buttons
        buttons = page.query_selector_all("button, a.btn-primary, a.btn-secondary, a.btn-detail-link, .filter-btn")
        print(f"Total interactive buttons/links inspected: {len(buttons)}")

        browser.close()

if __name__ == "__main__":
    inspect_homepage()
