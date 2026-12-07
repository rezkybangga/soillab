<#
.SYNOPSIS
    Menjalankan patch SQL v2 (database/sql/patch_v2_tidb.sql) ke database TiDB Cloud yang sudah ada.
.USAGE
    .\scripts\apply-patch-v2-tidb.ps1
#>

param(
    [string]$EnvFile = ".env.vercel.local",
    [string]$SqlFile = "database\sql\patch_v2_tidb.sql"
)

$ErrorActionPreference = "Stop"

$repoRoot = Split-Path -Parent $PSScriptRoot
$envPath = if ([System.IO.Path]::IsPathRooted($EnvFile)) { $EnvFile } else { Join-Path $repoRoot $EnvFile }
$sqlPath = if ([System.IO.Path]::IsPathRooted($SqlFile)) { $SqlFile } else { Join-Path $repoRoot $SqlFile }

if (-not (Test-Path $envPath)) {
    Write-Error "File $envPath tidak ditemukan."
    exit 1
}

$mysqlExe = @(
    "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe",
    (Get-Command "mysql.exe" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source -ErrorAction SilentlyContinue)
) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1

if (-not $mysqlExe) {
    Write-Error "mysql.exe tidak ditemukan. Salin isi $sqlPath ke TiDB Cloud SQL Editor."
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

Write-Host "Menerapkan patch SQL v2 ke TiDB Cloud ($($cfg['DB_HOST']):$($cfg['DB_PORT']))..." -ForegroundColor Cyan

$env:MYSQL_PWD = $cfg["DB_PASSWORD"]
try {
    Get-Content $sqlPath -Raw -Encoding UTF8 | & $mysqlExe --comments -h $cfg["DB_HOST"] -P $cfg["DB_PORT"] -u $cfg["DB_USERNAME"] --ssl-mode=REQUIRED
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Patch SQL gagal dengan exit code $LASTEXITCODE."
        exit $LASTEXITCODE
    }
    Write-Host "Berhasil! Skema database TiDB Cloud sudah diperbarui ke SoilLab v2." -ForegroundColor Green
}
finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}
