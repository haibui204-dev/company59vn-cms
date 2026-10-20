import os
import zipfile
import sys
import shutil

sys.stdout.reconfigure(encoding='utf-8')

project_dir = 'd:/Web 59/company59-cms'
output_zip = 'd:/Web 59/company59_viettel_idc_deploy.zip'

# Exclude patterns
EXCLUDE_DIRS = {
    '.git',
    '.github',
    'node_modules',
    'tests',
    'storage/logs',
    'storage/framework/cache/data',
    'storage/framework/sessions',
    'storage/framework/views',
}

EXCLUDE_FILES = {
    '.env',  # Exclude local dev env so production uses .env.production
    '.phpunit.result.cache',
    'phpunit.xml',
    'check_cats.php',
    '.DS_Store',
    'Thumbs.db',
}

print("=== BUILDING PRODUCTION DEPLOYMENT PACKAGE FOR VIETTEL IDC CPANEL ===")
print(f"Source Directory: {project_dir}")
print(f"Output Archive: {output_zip}\n")

if os.path.exists(output_zip):
    os.remove(output_zip)

file_count = 0
total_size = 0

with zipfile.ZipFile(output_zip, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as zipf:
    for root, dirs, files in os.walk(project_dir):
        # Calculate relative path
        rel_root = os.path.relpath(root, project_dir).replace('\\', '/')
        
        # Check excluded directories
        if any(rel_root == ex or rel_root.startswith(ex + '/') for ex in EXCLUDE_DIRS):
            continue
            
        for file in files:
            rel_file = file if rel_root == '.' else (rel_root + '/' + file)
            rel_file = rel_file.replace('\\', '/')
            
            # Check excluded files
            if file in EXCLUDE_FILES or file.endswith('.tmp') or file.endswith('.log'):
                continue
                
            abs_file = os.path.join(root, file)
            zipf.write(abs_file, rel_file)
            file_count += 1
            total_size += os.path.getsize(abs_file)

zip_size_mb = os.path.getsize(output_zip) / (1024 * 1024)
print(f"Deployment Package Created Successfully!")
print(f"Total Files Packaged: {file_count}")
print(f"Uncompressed Size: {total_size / (1024 * 1024):.2f} MB")
print(f"Compressed ZIP Size: {zip_size_mb:.2f} MB")
print(f"Location: {output_zip}")
