<#
.SYNOPSIS
    Menampilkan status Gercep Studio di PC Windows.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\status.ps1
#>
[CmdletBinding()]
param(
    [int]$Port = 8080
)

$ErrorActionPreference = 'SilentlyContinue'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$tailscale = if ($env:GERCEP_TAILSCALE) { $env:GERCEP_TAILSCALE } else { 'C:\Program Files\Tailscale\tailscale.exe' }

Write-Host 'Gercep Studio' -ForegroundColor Cyan
Write-Host "  Folder : $root"

$listener = Get-NetTCPConnection -LocalPort $Port -State Listen | Select-Object -First 1
if ($listener) {
    $proc = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)"
    $isGercepServer = ($proc.CommandLine -match "-S\s+127\.0\.0\.1:$Port") -and ($proc.CommandLine -match 'server\.php')
    Write-Host "  Server : jalan (PID $($listener.OwningProcess))"
    Write-Host "  Lokal  : http://127.0.0.1:$Port"
    if (-not $isGercepServer) {
        Write-Host '  PERINGATAN: port dipakai proses lain.' -ForegroundColor Yellow
    }
} else {
    Write-Host '  Server : mati' -ForegroundColor Yellow
}

# Cegah kejadian server publik diam-diam memakai database lokal.
$configCache = Join-Path $root 'bootstrap\cache\config.php'
if (Test-Path $configCache) {
    $cachedConfig = Get-Content $configCache -Raw
    if ($cachedConfig -match "'env'\s*=>\s*'production'" -and $cachedConfig -match 'production\.sqlite') {
        Write-Host '  Mode   : produksi (config cache aktif)'
    } else {
        Write-Host '  Mode   : PERINGATAN cache bukan konfigurasi produksi' -ForegroundColor Yellow
    }
} else {
    Write-Host '  Mode   : PERINGATAN config cache tidak ada, jalankan start.ps1' -ForegroundColor Yellow
}

if (Test-Path $tailscale) {
    $status = & $tailscale status --json | ConvertFrom-Json
    if ($status.BackendState -eq 'Running' -and $status.Self.DNSName) {
        $dnsName = $status.Self.DNSName.TrimEnd('.')
        Write-Host "  Publik : https://$dnsName"
    } else {
        Write-Host '  Tailscale: belum terhubung' -ForegroundColor Yellow
    }
    Write-Host ''
    & $tailscale funnel status
} else {
    Write-Host '  Tailscale: tidak terpasang'
}

Write-Host ''
Write-Host 'Log server : storage\logs\server.out.log'
Write-Host 'Log error  : storage\logs\server.err.log'

exit 0
