import os
import time
from playwright.sync_api import sync_playwright

def test_hero_banners():
    output_dir = r"C:\Users\roman\.gemini\antigravity-ide\brain\3a56f156-072b-4254-b46b-f18fdefebce5"
    os.makedirs(output_dir, exist_ok=True)

    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)

        # 1. Desktop Viewport (1440x900)
        page = browser.new_page(viewport={'width': 1440, 'height': 900})
        page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        page.wait_for_timeout(1000)

        print("Testing Slide 1...")
        page.screenshot(path=os.path.join(output_dir, "hero_slide_1_desktop.png"), full_page=False)

        # Click Next for Slide 2
        print("Clicking #hero-next for Slide 2...")
        page.click("#hero-next")
        page.wait_for_timeout(1000)
        page.screenshot(path=os.path.join(output_dir, "hero_slide_2_desktop.png"), full_page=False)

        # Click Next for Slide 3
        print("Clicking #hero-next for Slide 3...")
        page.click("#hero-next")
        page.wait_for_timeout(1000)
        page.screenshot(path=os.path.join(output_dir, "hero_slide_3_desktop.png"), full_page=False)

        # Click Next for Slide 4
        print("Clicking #hero-next for Slide 4...")
        page.click("#hero-next")
        page.wait_for_timeout(1000)
        page.screenshot(path=os.path.join(output_dir, "hero_slide_4_desktop.png"), full_page=False)

        # 2. Tablet Viewport (768x1024)
        print("Testing Tablet Viewport...")
        tablet_page = browser.new_page(viewport={'width': 768, 'height': 1024})
        tablet_page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        tablet_page.wait_for_timeout(1000)
        tablet_page.screenshot(path=os.path.join(output_dir, "hero_slide_tablet.png"), full_page=False)

        # 3. Mobile Viewport (375x812)
        print("Testing Mobile Viewport...")
        mobile_page = browser.new_page(viewport={'width': 375, 'height': 812})
        mobile_page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        mobile_page.wait_for_timeout(1000)
        mobile_page.screenshot(path=os.path.join(output_dir, "hero_slide_mobile.png"), full_page=False)

        browser.close()
        print("HERO_BANNERS_TEST_COMPLETE")

if __name__ == "__main__":
    test_hero_banners()
