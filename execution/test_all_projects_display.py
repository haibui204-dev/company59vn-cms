import os
from playwright.sync_api import sync_playwright

def test_projects_and_investments():
    output_dir = r"C:\Users\roman\.gemini\antigravity-ide\brain\3a56f156-072b-4254-b46b-f18fdefebce5"
    os.makedirs(output_dir, exist_ok=True)

    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page(viewport={'width': 1440, 'height': 900})

        # 1. Homepage Project Tabs Testing
        print("Testing Homepage Project Tabs...")
        page.goto("http://127.0.0.1:8000", wait_until="load", timeout=20000)
        page.locator('#projects').scroll_into_view_if_needed()
        page.wait_for_timeout(800)

        # Tab: All
        page.locator('#projects').screenshot(path=os.path.join(output_dir, "test_home_projects_all.png"))

        # Tab: Dan dung
        page.locator('.filter-btn[data-filter="dan-dung"]').click()
        page.wait_for_timeout(600)
        page.locator('#projects').screenshot(path=os.path.join(output_dir, "test_home_projects_dandung.png"))

        # Tab: Ha tang
        page.locator('.filter-btn[data-filter="ha-tang"]').click()
        page.wait_for_timeout(600)
        page.locator('#projects').screenshot(path=os.path.join(output_dir, "test_home_projects_hatang.png"))

        # Tab: Quoc phong
        page.locator('.filter-btn[data-filter="quoc-phong"]').click()
        page.wait_for_timeout(600)
        page.locator('#projects').screenshot(path=os.path.join(output_dir, "test_home_projects_quocphong.png"))

        # Tab: Cong nghiep
        page.locator('.filter-btn[data-filter="cong-nghiep"]').click()
        page.wait_for_timeout(600)
        page.locator('#projects').screenshot(path=os.path.join(output_dir, "test_home_projects_congnghiep.png"))

        # 2. Projects Catalog Page
        print("Testing /cong-trinh Catalog Page...")
        page.goto("http://127.0.0.1:8000/cong-trinh", wait_until="load", timeout=20000)
        page.wait_for_timeout(800)
        page.screenshot(path=os.path.join(output_dir, "test_catalog_projects.png"), full_page=True)

        # 3. Investment Projects Catalog Page
        print("Testing /du-an-dau-tu Catalog Page...")
        page.goto("http://127.0.0.1:8000/du-an-dau-tu", wait_until="load", timeout=20000)
        page.wait_for_timeout(800)
        page.screenshot(path=os.path.join(output_dir, "test_catalog_investments.png"), full_page=True)

        browser.close()
        print("PROJECTS_AND_INVESTMENTS_TEST_COMPLETE")

if __name__ == "__main__":
    test_projects_and_investments()
