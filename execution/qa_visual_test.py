import os
import time
from playwright.sync_api import sync_playwright

def run_qa():
    output_dir = r"C:\Users\roman\.gemini\antigravity-ide\brain\6b0a2fa8-bdf7-42a7-80a9-2f0b3f999a6c"
    os.makedirs(output_dir, exist_ok=True)
    
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        
        # 1. Desktop Viewport (1440x900)
        context = browser.new_context(viewport={'width': 1440, 'height': 900})
        page = context.new_page()
        
        print("Loading Desktop Homepage...", flush=True)
        page.goto("http://127.0.0.1:8000", wait_until="load", timeout=15000)
        page.wait_for_timeout(1000)
        
        # Screenshot Hero & Top
        page.screenshot(path=os.path.join(output_dir, "qa_desktop_home.png"), full_page=False)
        print("Captured qa_desktop_home.png", flush=True)
        
        # Scroll slightly to trigger sticky header
        page.evaluate("window.scrollBy(0, 300)")
        page.wait_for_timeout(500)
        page.screenshot(path=os.path.join(output_dir, "qa_desktop_sticky_nav.png"), full_page=False)
        print("Captured qa_desktop_sticky_nav.png", flush=True)
        
        # 2. Projects Catalog Page
        print("Loading Projects Catalog...", flush=True)
        page.goto("http://127.0.0.1:8000/cong-trinh", wait_until="load", timeout=15000)
        page.wait_for_timeout(500)
        page.screenshot(path=os.path.join(output_dir, "qa_desktop_projects.png"), full_page=False)
        print("Captured qa_desktop_projects.png", flush=True)
        
        # 3. Mobile Viewport (375x812 - iPhone X/12)
        print("Loading Mobile Viewport...", flush=True)
        mobile_context = browser.new_context(
            viewport={'width': 375, 'height': 812},
            user_agent="Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/605.1.15"
        )
        mobile_page = mobile_context.new_page()
        mobile_page.goto("http://127.0.0.1:8000", wait_until="load", timeout=15000)
        mobile_page.wait_for_timeout(500)
        mobile_page.screenshot(path=os.path.join(output_dir, "qa_mobile_home.png"), full_page=False)
        print("Captured qa_mobile_home.png", flush=True)
        
        # Click sidemenu trigger
        trigger = mobile_page.locator("#sidemenu-trigger")
        if trigger.count() > 0:
            trigger.click()
            mobile_page.wait_for_timeout(500)
            mobile_page.screenshot(path=os.path.join(output_dir, "qa_mobile_sidemenu.png"), full_page=False)
            print("Captured qa_mobile_sidemenu.png", flush=True)
            
        browser.close()
        print("ALL_CAPTURES_SUCCESSFUL", flush=True)

if __name__ == "__main__":
    run_qa()
