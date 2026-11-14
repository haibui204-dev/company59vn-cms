import sqlite3
import re
import sys

sys.stdout.reconfigure(encoding='utf-8')

db_path = 'd:/Web 59/company59-cms/database/database.sqlite'
sql_out_path = 'd:/Web 59/company59-cms/database/fixtures/company59_production_clean.sql'

con = sqlite3.connect(db_path)
cur = con.cursor()

tables = [row[0] for row in cur.execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name").fetchall()]

output = []
output.append("-- ============================================================================")
output.append("-- COMPANY 59 (BỘ QUỐC PHÒNG) - PRODUCTION DATABASE DUMP")
output.append("-- Engine: MySQL 8.0+ / MariaDB 10.6+ Compatible (Viettel IDC Hosting)")
output.append("-- Character Set: utf8mb4 / Collation: utf8mb4_unicode_ci")
output.append("-- ============================================================================\n")
output.append("SET FOREIGN_KEY_CHECKS=0;")
output.append("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';")
output.append("SET NAMES utf8mb4;\n")

for table in tables:
    if table in ['migrations', 'personal_access_tokens']:
        continue
    
    # Get columns
    col_info = cur.execute(f"PRAGMA table_info({table})").fetchall()
    # cid, name, type, notnull, dflt_value, pk
    
    output.append(f"-- --------------------------------------------------------")
    output.append(f"-- Table structure for `{table}`")
    output.append(f"-- --------------------------------------------------------")
    output.append(f"DROP TABLE IF EXISTS `{table}`;")
    
    col_defs = []
    pks = []
    
    for c in col_info:
        c_name = c[1]
        c_type = c[2].upper()
        c_notnull = c[3]
        c_default = c[4]
        c_pk = c[5]
        
        # MySQL type mapping
        if 'INT' in c_type:
            my_type = 'BIGINT UNSIGNED' if 'INT' in c_type and c_pk else 'INT'
        elif 'VARCHAR' in c_type or 'CHAR' in c_type:
            my_type = c_type
        elif 'TEXT' in c_type or c_type == '':
            my_type = 'LONGTEXT'
        elif 'DATETIME' in c_type or 'TIMESTAMP' in c_type:
            my_type = 'DATETIME'
        elif 'FLOAT' in c_type or 'DOUBLE' in c_type or 'DECIMAL' in c_type:
            my_type = 'DECIMAL(15,2)'
        else:
            my_type = 'VARCHAR(255)'
            
        def_str = f"  `{c_name}` {my_type}"
        if c_notnull and not c_pk:
            def_str += " NOT NULL"
            
        if c_default is not None:
            def_str += f" DEFAULT {c_default}"
        elif not c_notnull and not c_pk:
            def_str += " DEFAULT NULL"
            
        if c_pk and len([x for x in col_info if x[5]]) == 1 and ('INT' in c_type or c_type == 'INTEGER'):
            def_str += " AUTO_INCREMENT"
            
        col_defs.append(def_str)
        if c_pk:
            pks.append(f"`{c_name}`")
            
    if pks:
        col_defs.append(f"  PRIMARY KEY ({', '.join(pks)})")
        
    create_sql = f"CREATE TABLE `{table}` (\n" + ",\n".join(col_defs) + "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n"
    output.append(create_sql)
    
    # Dump Data
    rows = cur.execute(f"SELECT * FROM `{table}`").fetchall()
    if rows:
        output.append(f"-- Dumping data for table `{table}` ({len(rows)} records)")
        col_names = [f"`{c[1]}`" for c in col_info]
        
        insert_prefix = f"INSERT INTO `{table}` ({', '.join(col_names)}) VALUES\n"
        row_strs = []
        for r in rows:
            val_strs = []
            for v in r:
                if v is None:
                    val_strs.append("NULL")
                elif isinstance(v, (int, float)):
                    val_strs.append(str(v))
                else:
                    # Escape string
                    s = str(v).replace("\\", "\\\\").replace("'", "''").replace("\r\n", "\\r\\n").replace("\n", "\\n").replace("\r", "\\r")
                    val_strs.append(f"'{s}'")
            row_strs.append(f"({', '.join(val_strs)})")
            
        output.append(insert_prefix + ",\n".join(row_strs) + ";\n")

output.append("SET FOREIGN_KEY_CHECKS=1;")
output.append("-- End of Dump\n")

with open(sql_out_path, 'w', encoding='utf-8') as f:
    f.write("\n".join(output))

print(f"Clean MySQL dump generated successfully at: {sql_out_path}")
print(f"Total tables exported: {len(tables)}")
