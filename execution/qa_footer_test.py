import os
import time
from playwright.sync_api import sync_playwright

def run_qa():
    output_dir = r"C:\Users\roman\.gemini\antigravity-ide\brain\6b0a2fa8-bdf7-42a7-80a9-2f0b3f999a6c"
    os.makedirs(output_dir, exist_ok=True)
    
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        context = browser.new_context(viewport={'width': 1440, 'height': 900})
        page = context.new_page()
        
        page.goto("http://127.0.0.1:8000", wait_until="load", timeout=15000)
        page.wait_for_timeout(500)
        
        # Scroll to footer
        page.evaluate("window.scrollTo(0, document.body.scrollHeight)")
        page.wait_for_timeout(500)
        page.screenshot(path=os.path.join(output_dir, "qa_desktop_footer.png"), full_page=False)
        print("Captured qa_desktop_footer.png", flush=True)
        
        browser.close()

if __name__ == "__main__":
    run_qa()
