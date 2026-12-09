<#
.SYNOPSIS
    Membuat backup database dan file upload privat Gercep Studio.

.DESCRIPTION
    - Database SQLite dibackup konsisten dengan `VACUUM INTO`.
    - Folder storage\app\private disalin apa adanya.
    - Hasil dikemas menjadi satu file ZIP.
    - Backup lama dihapus setelah melewati batas retensi.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\backup.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\backup.ps1 -Destination D:\Backup\Gercep -KeepDays 30
#>
[CmdletBinding()]
param(
    [string]$Destination = 'D:\AKMAL\gercep\backups',
    [int]$KeepDays = 14
)

$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
Set-Location $root

$php = if ($env:GERCEP_PHP) { $env:GERCEP_PHP } else { 'D:\AKMAL\tools\php84\php.exe' }
if (-not (Test-Path $php)) {
    throw "PHP tidak ditemukan di $php. Set GERCEP_PHP ke lokasi php.exe."
}

$db = Join-Path $root 'database\production.sqlite'
if (-not (Test-Path $db)) {
    throw "Database produksi tidak ditemukan: $db"
}

New-Item -ItemType Directory -Force $Destination | Out-Null

$stamp = Get-Date -Format 'yyyy-MM-dd_HHmm'
$temp = Join-Path $Destination "_tmp-$stamp"
New-Item -ItemType Directory -Force $temp | Out-Null

try {
    $dbBackup = Join-Path $temp 'production.sqlite'
    & $php (Join-Path $PSScriptRoot 'backup-db.php') $db $dbBackup
    if ($LASTEXITCODE -ne 0) {
        throw 'Backup database gagal.'
    }

    $private = Join-Path $root 'storage\app\private'
    if (Test-Path $private) {
        Copy-Item -Path $private -Destination (Join-Path $temp 'private') -Recurse -Force
    }

    $zip = Join-Path $Destination "gercep-$stamp.zip"
    Compress-Archive -Path (Join-Path $temp '*') -DestinationPath $zip -CompressionLevel Optimal -Force
    Write-Host "Backup dibuat: $zip"
} finally {
    Remove-Item $temp -Recurse -Force -ErrorAction SilentlyContinue
}

Get-ChildItem $Destination -Filter 'gercep-*.zip' |
    Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$KeepDays) } |
    Remove-Item -Force -ErrorAction SilentlyContinue
