$original = 'D:\Web 59'
$copy = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b15-20261027-211042'

'owner_public_htaccess_sha256=' + (Get-FileHash (Join-Path $original 'company59-cms\public\.htaccess') -Algorithm SHA256).Hash
'owner_composer_json_sha256=' + (Get-FileHash (Join-Path $original 'company59-cms\composer.json') -Algorithm SHA256).Hash
'owner_composer_lock_sha256=' + (Get-FileHash (Join-Path $original 'company59-cms\composer.lock') -Algorithm SHA256).Hash
'copy_public_htaccess_sha256=' + (Get-FileHash (Join-Path $copy 'company59-cms\public\.htaccess') -Algorithm SHA256).Hash
'copy_composer_json_sha256=' + (Get-FileHash (Join-Path $copy 'company59-cms\composer.json') -Algorithm SHA256).Hash
'copy_composer_lock_sha256=' + (Get-FileHash (Join-Path $copy 'company59-cms\composer.lock') -Algorithm SHA256).Hash

$prodEnv = Join-Path $original 'company59-cms\.env.production'
if (Test-Path $prodEnv) {
    $item = Get-Item $prodEnv
    'owner_env_production_present=True'
    'owner_env_production_bytes=' + $item.Length
    'owner_env_production_last_write=' + $item.LastWriteTime.ToString('o')
} else {
    'owner_env_production_present=False'
}

'copy_env_production_present=' + (Test-Path (Join-Path $copy 'company59-cms\.env.production'))
'copy_env_present=' + (Test-Path (Join-Path $copy 'company59-cms\.env'))
'copy_public_fonts_present=' + (Test-Path (Join-Path $copy 'company59-cms\public\fonts'))
'copy_composer_json_unchanged=' + ((Get-FileHash (Join-Path $copy 'company59-cms\composer.json') -Algorithm SHA256).Hash -eq (Get-FileHash (Join-Path $original 'company59-cms\composer.json') -Algorithm SHA256).Hash)
'copy_composer_lock_unchanged=' + ((Get-FileHash (Join-Path $copy 'company59-cms\composer.lock') -Algorithm SHA256).Hash -eq (Get-FileHash (Join-Path $original 'company59-cms\composer.lock') -Algorithm SHA256).Hash)
