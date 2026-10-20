import sqlite3
import sys

sys.stdout.reconfigure(encoding='utf-8')

db_path = 'd:/Web 59/company59-cms/database/database.sqlite'
con = sqlite3.connect(db_path)
cur = con.cursor()

print("--- 1. Sanitizing Categories ---")
# Keep only standard category IDs 1, 2, 3, 4, 5, 6
cur.execute("DELETE FROM oc_category_description WHERE category_id NOT IN (1, 2, 3, 4, 5, 6)")
cur.execute("DELETE FROM oc_category WHERE category_id NOT IN (1, 2, 3, 4, 5, 6)")

# Ensure standard category names
cur.execute("UPDATE oc_category_description SET name = 'Sở chỉ huy & Công trình Dân dụng' WHERE category_id = 1 AND language_id = 1")
cur.execute("UPDATE oc_category_description SET name = 'Hạ tầng Kỹ thuật KCN' WHERE category_id = 2 AND language_id = 1")
cur.execute("UPDATE oc_category_description SET name = 'Công trình Quốc phòng Đặc biệt' WHERE category_id = 3 AND language_id = 1")
cur.execute("UPDATE oc_category_description SET name = 'Công trình Công nghiệp Hiện đại' WHERE category_id = 4 AND language_id = 1")
cur.execute("UPDATE oc_category_description SET name = 'Tin tức Công ty' WHERE category_id = 5 AND language_id = 1")
cur.execute("UPDATE oc_category_description SET name = 'Tin tức Chuyển đổi số & Hoạt động 2026' WHERE category_id = 6 AND language_id = 1")

print("--- 2. Sanitizing Projects ---")
# Restore Project 1 title
cur.execute("UPDATE oc_congtrinhxaydung_description SET name = 'Trụ Sở Chỉ Huy Cơ Quan BQP - Hà Nội', intro = 'Dự án Nhà chỉ huy trung tâm Bộ Quốc Phòng tại Ba Đình - Hà Nội với kiến trúc hiện đại, bền vững và trang thiết bị tối tân.', description = 'Dự án Nhà chỉ huy trung tâm Bộ Quốc Phòng tại Ba Đình - Hà Nội với kiến trúc hiện đại, bền vững và trang thiết bị tối tân.' WHERE congtrinhxaydung_id = 1 AND language_id = 1")

# Clean project category mappings
cur.execute("UPDATE oc_congtrinhxaydung SET category_id = 1 WHERE congtrinhxaydung_id IN (1, 2, 3, 4, 14, 17)")
cur.execute("UPDATE oc_congtrinhxaydung SET category_id = 2 WHERE congtrinhxaydung_id IN (5, 6, 7, 15)")
cur.execute("UPDATE oc_congtrinhxaydung SET category_id = 3 WHERE congtrinhxaydung_id IN (8, 9, 10, 18)")
cur.execute("UPDATE oc_congtrinhxaydung SET category_id = 4 WHERE congtrinhxaydung_id IN (11, 12, 13, 16, 19)")

print("--- 3. Sanitizing News Articles ---")
# Delete any mock test news with id 55 or invalid categories
cur.execute("DELETE FROM oc_news_description WHERE news_id = 55")
cur.execute("DELETE FROM oc_news WHERE news_id = 55")

# Map news articles to valid categories (5: Tin công ty, 6: Hoạt động / Chuyển đổi số)
cur.execute("UPDATE oc_news SET category_id = 5 WHERE news_id IN (1, 4, 5, 7, 9, 10, 11, 13, 14)")
cur.execute("UPDATE oc_news SET category_id = 6 WHERE news_id IN (2, 3, 6, 8, 12, 15)")

print("--- 4. Purging Mock Contact Submissions ---")
cur.execute("DELETE FROM oc_contact WHERE email LIKE '%apitest%' OR email LIKE '%nguyenvanb_%' OR email LIKE '%@example.com%'")

# Check remaining contacts
rem_contacts = cur.execute("SELECT COUNT(*) FROM oc_contact").fetchone()[0]
print(f"Remaining legitimate contacts: {rem_contacts}")

print("--- 5. Sanitizing Admin Users ---")
cur.execute("UPDATE oc_user SET email = 'admin@company59.vn' WHERE username = 'admin'")

con.commit()
con.close()
print("Database sanitization complete!")
