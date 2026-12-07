<#
.SYNOPSIS
    Upload otomatis semua Environment Variable dari .env.vercel.local ke project Vercel.
.USAGE
    .\scripts\upload-vercel-env.ps1
#>

param(
    [string]$EnvFile = ".env.vercel.local",
    [string[]]$Environments = @("production", "preview", "development")
)

$ErrorActionPreference = "Stop"

# Tambahkan Node.js Laragon ke PATH jika belum ada di sistem
$laragonNode = "C:\laragon\bin\nodejs\node-v22"
if ((Test-Path $laragonNode) -and ($env:PATH -notlike "*$laragonNode*")) {
    $env:PATH = "$laragonNode;$env:PATH"
}

$npxCmd = Get-Command "npx.cmd" -ErrorAction SilentlyContinue
if (-not $npxCmd) {
    Write-Error "npx.cmd tidak ditemukan. Pastikan Node.js sudah terpasang atau berada di PATH."
    exit 1
}

$repoRoot = Split-Path -Parent $PSScriptRoot
$envPath = if ([System.IO.Path]::IsPathRooted($EnvFile)) { $EnvFile } else { Join-Path $repoRoot $EnvFile }

if (-not (Test-Path $envPath)) {
    Write-Error "File $envPath tidak ditemukan. Buat file tersebut terlebih dahulu."
    exit 1
}

Push-Location $repoRoot
try {
    # Pastikan project Vercel sudah terhubung (.vercel/project.json)
    if (-not (Test-Path (Join-Path $repoRoot ".vercel\project.json"))) {
        Write-Host "Menghubungkan folder ini ke project Vercel..." -ForegroundColor Cyan
        & $npxCmd.Source vercel@latest link --yes
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Silakan login Vercel terlebih dahulu jika diminta..." -ForegroundColor Yellow
            & $npxCmd.Source vercel@latest login
            & $npxCmd.Source vercel@latest link
        }
    }

    # Parse KEY=VALUE dari file env
    $vars = [ordered]@{}
    foreach ($rawLine in Get-Content $envPath -Encoding UTF8) {
        $line = $rawLine.Trim()
        if ([string]::IsNullOrWhiteSpace($line) -or $line.StartsWith("#")) {
            continue
        }
        $eqIdx = $line.IndexOf("=")
        if ($eqIdx -lt 1) {
            continue
        }
        $key = $line.Substring(0, $eqIdx).Trim()
        $val = $line.Substring($eqIdx + 1).Trim()
        if (($val.StartsWith('"') -and $val.EndsWith('"')) -or ($val.StartsWith("'") -and $val.EndsWith("'"))) {
            $val = $val.Substring(1, $val.Length - 2)
        }
        $vars[$key] = $val
    }

    Write-Host "Mengunggah $($vars.Count) Environment Variable ke Vercel..." -ForegroundColor Green

    foreach ($entry in $vars.GetEnumerator()) {
        $key = $entry.Key
        $val = $entry.Value

        foreach ($targetEnv in $Environments) {
            Write-Host " -> $key ($targetEnv)" -NoNewline

            $psi = New-Object System.Diagnostics.ProcessStartInfo
            $psi.FileName = $npxCmd.Source
            $psi.Arguments = "vercel@latest env add $key $targetEnv --force"
            $psi.WorkingDirectory = $repoRoot
            $psi.RedirectStandardInput = $true
            $psi.RedirectStandardOutput = $true
            $psi.RedirectStandardError = $true
            $psi.UseShellExecute = $false

            $proc = New-Object System.Diagnostics.Process
            $proc.StartInfo = $psi
            [void]$proc.Start()
            $proc.StandardInput.Write($val)
            $proc.StandardInput.Close()
            $stdout = $proc.StandardOutput.ReadToEnd()
            $stderr = $proc.StandardError.ReadToEnd()
            $proc.WaitForExit()

            if ($proc.ExitCode -eq 0) {
                Write-Host " [OK]" -ForegroundColor Green
            } else {
                Write-Host " [GAGAL]" -ForegroundColor Red
                Write-Warning ($stderr + " " + $stdout).Trim()
            }
        }
    }

    Write-Host "`nSelesai! Silakan jalankan 'npx.cmd vercel@latest --prod' atau klik Redeploy di Vercel Dashboard." -ForegroundColor Cyan
}
finally {
    Pop-Location
}
