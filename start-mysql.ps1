param(
  [string]$DatabaseUser = 'root',
  [string]$Php = 'C:\xampp\php\php.exe',
  [int]$Port = 8767
)
$ErrorActionPreference = 'Stop'
$oldDsn = $env:DB_DSN
$oldUser = $env:DB_USER
$oldPass = $env:DB_PASS
$password = Read-Host 'Mot de passe du compte MySQL local' -AsSecureString
$pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($password)
$configPath = Join-Path $PSScriptRoot 'data\mysql-local.json'
$createdConfig = $false
Push-Location $PSScriptRoot
try {
  $env:DB_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=sillage_crm_646fbe65;charset=utf8mb4'
  $env:DB_USER = $DatabaseUser
  $env:DB_PASS = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
  New-Item -ItemType Directory -Path (Join-Path $PSScriptRoot 'data') -Force | Out-Null
  if (Test-Path -LiteralPath $configPath) { throw 'Une configuration MySQL locale est déjà utilisée.' }
  $config = @{ dsn=$env:DB_DSN; user=$env:DB_USER; password=$env:DB_PASS } | ConvertTo-Json -Compress
  [System.IO.File]::WriteAllText($configPath, $config, (New-Object System.Text.UTF8Encoding($false)))
  $createdConfig = $true
  & $Php -r "require 'db.php'; echo 'Connexion MySQL établie.'.PHP_EOL;"
  if ($LASTEXITCODE -ne 0) { throw 'Connexion MySQL impossible. Vérifiez le compte et le mot de passe.' }
  $sessions = Join-Path $PSScriptRoot 'data\sessions'
  New-Item -ItemType Directory -Path $sessions -Force | Out-Null
  Write-Host "Sillage : http://127.0.0.1:$Port/"
  Write-Host 'Gardez cette fenêtre ouverte pendant l’utilisation.'
  & $Php -d "session.save_path=$sessions" -S "127.0.0.1:$Port" -t (Join-Path $PSScriptRoot 'public')
} finally {
  if ($createdConfig -and (Test-Path -LiteralPath $configPath)) { Remove-Item -LiteralPath $configPath }
  [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
  $env:DB_DSN = $oldDsn
  $env:DB_USER = $oldUser
  $env:DB_PASS = $oldPass
  Pop-Location
}
