#!/usr/bin/env python3
import re
import sqlite3
import os

def convert_mysql_to_sqlite(sql_file, sqlite_db):
    if os.path.exists(sqlite_db):
        os.remove(sqlite_db)
        
    conn = sqlite3.connect(sqlite_db)
    cursor = conn.cursor()

    with open(sql_file, 'r', encoding='utf-8', errors='ignore') as f:
        sql_content = f.read()

    # Clean MySQL-specific syntax
    sql_content = re.sub(r'/\*!.*?\*/;', '', sql_content)
    sql_content = re.sub(r'ENGINE=InnoDB.*?;', ';', sql_content)
    sql_content = re.sub(r'AUTO_INCREMENT=\d+', '', sql_content)
    sql_content = re.sub(r'unsigned', '', sql_content)
    sql_content = re.sub(r'LOCK TABLES.*?;', '', sql_content)
    sql_content = re.sub(r'UNLOCK TABLES;', '', sql_content)
    sql_content = re.sub(r'KEY `.*?` \(.*?\),?', '', sql_content)
    sql_content = re.sub(r'UNIQUE KEY `.*?` \(.*?\),?', '', sql_content)
    sql_content = re.sub(r'FULLTEXT KEY `.*?` \(.*?\),?', '', sql_content)
    sql_content = re.sub(r',(\s*\))', r'\1', sql_content)

    statements = sql_content.split(';')
    success = 0
    errors = 0

    for stmt in statements:
        stmt = stmt.strip()
        if not stmt or stmt.startswith('--') or stmt.startswith('/*'):
            continue
        try:
            cursor.execute(stmt)
            success += 1
        except Exception as e:
            errors += 1

    conn.commit()
    conn.close()
    print(f"SQLite conversion complete: {sqlite_db} ({success} statements executed, {errors} skipped)")

if __name__ == '__main__':
    sql_file = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '.tmp', 'company59_production.sql'))
    sqlite_db = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'company59-cms', 'database', 'database.sqlite'))
    convert_mysql_to_sqlite(sql_file, sqlite_db)
