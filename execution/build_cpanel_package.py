#!/usr/bin/env python3
import os
import zipfile

def build_package():
    cms_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'company59-cms'))
    tmp_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '.tmp'))
    os.makedirs(tmp_dir, exist_ok=True)
    
    zip_path = os.path.join(tmp_dir, 'company59_cpanel_deploy.zip')
    if os.path.exists(zip_path):
        os.remove(zip_path)

    exclude_dirs = {'.git', '.gemini', 'node_modules', 'storage/logs', 'tests', '.tmp', 'storage/framework/cache'}
    exclude_files = {'.env', '.env.production', 'company59_cpanel_deploy.zip'}

    print(f"Building deployment zip package: {zip_path}")
    count = 0

    with zipfile.ZipFile(zip_path, 'w', zipfile.ZIP_DEFLATED) as zipf:
        for root, dirs, files in os.walk(cms_dir):
            rel_root = os.path.relpath(root, cms_dir)
            
            # Skip excluded dirs
            dirs[:] = [d for d in dirs if d not in exclude_dirs and not d.endswith('.sql')]

            for file in files:
                if file in exclude_files or file.endswith('.sql') or file.endswith('.zip'):
                    continue
                
                abs_file = os.path.join(root, file)
                rel_file = os.path.relpath(abs_file, cms_dir)
                zipf.write(abs_file, rel_file)
                count += 1

    print(f"Successfully packaged {count} files into {zip_path}")

if __name__ == '__main__':
    build_package()
