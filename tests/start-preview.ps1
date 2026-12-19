Set-Location (Split-Path $PSScriptRoot -Parent)
$env:DB_NAME='balsiu_kebabai_preview'
$env:APP_ENV='development'
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8092 tests/preview-router.php
