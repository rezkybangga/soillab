<#
.SYNOPSIS
    Import database/sql/soillab_tidb.sql langsung ke TiDB Cloud menggunakan kredensial di .env.vercel.local.
.USAGE
    .\scripts\import-tidb.ps1
#>

param(
    [string]$EnvFile = ".env.vercel.local",
    [string]$SqlFile = "database\sql\soillab_tidb.sql"
)

$ErrorActionPreference = "Stop"

$repoRoot = Split-Path -Parent $PSScriptRoot
$envPath = if ([System.IO.Path]::IsPathRooted($EnvFile)) { $EnvFile } else { Join-Path $repoRoot $EnvFile }
$sqlPath = if ([System.IO.Path]::IsPathRooted($SqlFile)) { $SqlFile } else { Join-Path $repoRoot $SqlFile }

if (-not (Test-Path $envPath)) {
    Write-Error "File $envPath tidak ditemukan."
    exit 1
}
if (-not (Test-Path $sqlPath)) {
    Write-Error "File SQL $sqlPath tidak ditemukan."
    exit 1
}

$mysqlExe = @(
    "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe",
    (Get-Command "mysql.exe" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source -ErrorAction SilentlyContinue)
) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1

if (-not $mysqlExe) {
    Write-Error "mysql.exe tidak ditemukan. Anda dapat menyalin isi $sqlPath ke TiDB Cloud SQL Editor."
    exit 1
}

$cfg = @{}
foreach ($rawLine in Get-Content $envPath -Encoding UTF8) {
    $line = $rawLine.Trim()
    if ([string]::IsNullOrWhiteSpace($line) -or $line.StartsWith("#")) { continue }
    $eqIdx = $line.IndexOf("=")
    if ($eqIdx -lt 1) { continue }
    $k = $line.Substring(0, $eqIdx).Trim()
    $v = $line.Substring($eqIdx + 1).Trim()
    if (($v.StartsWith('"') -and $v.EndsWith('"')) -or ($v.StartsWith("'") -and $v.EndsWith("'"))) {
        $v = $v.Substring(1, $v.Length - 2)
    }
    $cfg[$k] = $v
}

$hostName = $cfg["DB_HOST"]
$port = $cfg["DB_PORT"]
$user = $cfg["DB_USERNAME"]
$pass = $cfg["DB_PASSWORD"]

Write-Host "Mengimpor $SqlFile ke TiDB Cloud ($hostName`:$port)..." -ForegroundColor Cyan

$env:MYSQL_PWD = $pass
try {
    Get-Content $sqlPath -Raw -Encoding UTF8 | & $mysqlExe --comments -h $hostName -P $port -u $user --ssl-mode=REQUIRED
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Import SQL gagal dengan exit code $LASTEXITCODE."
        exit $LASTEXITCODE
    }
    Write-Host "Berhasil! Database 'soillab' beserta tabel & akun default (admin / qwerty) sudah masuk ke TiDB Cloud." -ForegroundColor Green
}
finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}
