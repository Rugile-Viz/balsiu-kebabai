param([switch]$Setup)
$ErrorActionPreference = 'Stop'
# XAMPP layout: <xampp>/htdocs/<project>/bin. Set before launching PHP.
$xamppRoot = (Resolve-Path (Join-Path $PSScriptRoot '../../..')).Path
$env:OPENSSL_CONF = Join-Path $xamppRoot 'apache/conf/openssl.cnf'
$phpExecutable = Join-Path $xamppRoot 'php/php.exe'
$workerScript = Join-Path $PSScriptRoot 'push.php'
if ($Setup) { & $phpExecutable $workerScript --setup } else { & $phpExecutable $workerScript }
exit $LASTEXITCODE
