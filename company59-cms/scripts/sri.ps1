$files = @('public/vendor/aos/aos.css','public/vendor/aos/aos.js','public/vendor/glightbox/glightbox.min.css','public/vendor/glightbox/glightbox.min.js','public/vendor/fontawesome/css/all.min.css')
foreach ($f in $files) {
  $bytes = [System.IO.File]::ReadAllBytes($f)
  $sha = [System.Security.Cryptography.SHA384]::Create()
  $hash = $sha.ComputeHash($bytes)
  $b64 = [Convert]::ToBase64String($hash)
  Write-Host ($f + '  sha384-' + $b64)
}