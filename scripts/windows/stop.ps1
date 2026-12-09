<#
.SYNOPSIS
    Menghentikan server Gercep Studio di PC Windows.

.DESCRIPTION
    Menghentikan proses `php artisan serve` di port yang dipilih dan
    menonaktifkan konfigurasi Tailscale Funnel/Serve untuk port tersebut.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\stop.ps1
#>
[CmdletBinding()]
param(
    [int]$Port = 8080
)

$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$tailscale = if ($env:GERCEP_TAILSCALE) { $env:GERCEP_TAILSCALE } else { 'C:\Program Files\Tailscale\tailscale.exe' }

$listener = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue | Select-Object -First 1
if ($listener) {
    $proc = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)" -ErrorAction SilentlyContinue
    $isGercepServer = ($proc.CommandLine -match "-S\s+127\.0\.0\.1:$Port") -and ($proc.CommandLine -match 'server\.php')

    if ($isGercepServer) {
        $artisanPid = $null
        $parent = Get-CimInstance Win32_Process -Filter "ProcessId=$($proc.ParentProcessId)" -ErrorAction SilentlyContinue
        for ($i = 0; $i -lt 4 -and $parent; $i++) {
            if ($parent.CommandLine -match 'artisan\s+serve') {
                $artisanPid = $parent.ProcessId
                break
            }
            $parent = Get-CimInstance Win32_Process -Filter "ProcessId=$($parent.ParentProcessId)" -ErrorAction SilentlyContinue
        }

        Stop-Process -Id $listener.OwningProcess -Force
        if ($artisanPid) { Stop-Process -Id $artisanPid -Force }
        Write-Host "Server di port $Port dihentikan."
    } else {
        Write-Host "Port $Port dipakai proses lain; tidak dihentikan: $($proc.CommandLine)"
    }
} else {
    Write-Host "Tidak ada server yang mendengarkan di port $Port."
}

if (Test-Path $tailscale) {
    & $tailscale funnel reset 2>&1 | Out-Null
    Write-Host 'Tailscale Funnel dimatikan.'
}
