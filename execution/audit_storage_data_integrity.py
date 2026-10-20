import sqlite3
import os
import json

db_path = "d:/Web 59/company59-cms/database/database.sqlite"
public_root = "d:/Web 59/company59-cms/public"
storage_app = "d:/Web 59/company59-cms/storage/app"

conn = sqlite3.connect(db_path)
conn.row_factory = sqlite3.Row
cursor = conn.cursor()

tables_to_check = [
    ("media", "file_path", "disk"),
    ("oc_formtuyendung", "cv_file", None),
    ("oc_congtrinhxaydung", "image", None),
    ("oc_news", "image", None),
    ("oc_duandautu", "image", None),
    ("oc_congtythanhvien", "image", None),
    ("oc_lanhdao", "image", None),
    ("oc_lichsu", "image", None),
    ("oc_banner", "image", None),
    ("oc_awards", "image", None),
]

report = {}

for tbl, col, disk_col in tables_to_check:
    try:
        cursor.execute(f"SELECT COUNT(*) as total FROM {tbl} WHERE {col} IS NOT NULL AND {col} != ''")
        total = cursor.fetchone()['total']
        
        cursor.execute(f"SELECT {col}" + (f", {disk_col}" if disk_col else "") + f" FROM {tbl} WHERE {col} IS NOT NULL AND {col} != '' LIMIT 500")
        rows = cursor.fetchall()
        
        missing = 0
        existing = 0
        samples = []
        for r in rows:
            path = r[col]
            # Check public path and storage app path
            p_full = os.path.join(public_root, path.lstrip('/'))
            s_full = os.path.join(storage_app, path.lstrip('/'))
            
            if os.path.exists(p_full) or os.path.exists(s_full):
                existing += 1
            else:
                missing += 1
                if len(samples) < 5:
                    samples.append(path)
                    
        report[tbl] = {
            "column": col,
            "total_records": total,
            "existing_files": existing,
            "missing_physical_files": missing,
            "missing_samples": samples
        }
    except Exception as e:
        report[tbl] = {"error": str(e)}

conn.close()

print(json.dumps(report, indent=2))
with open("d:/Web 59/.tmp/storage_data_integrity.json", "w", encoding="utf-8") as f:
    json.dump(report, f, indent=2, ensure_ascii=False)
