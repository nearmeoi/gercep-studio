<#
.SYNOPSIS
    Menjalankan Gercep Studio di PC Windows dan membuka akses publik lewat Tailscale Funnel.

.DESCRIPTION
    - Memakai PHP 8.4 portable (default: D:\AKMAL\tools\php84\php.exe)
    - Database SQLite persisten: database\production.sqlite
    - APP_URL diambil otomatis dari nama DNS Tailscale
    - Menjalankan migrasi, cache produksi, server PHP, dan Funnel

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\start.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\start.ps1 -Port 8080 -NoTunnel
#>
[CmdletBinding()]
param(
    [int]$Port = 8080,
    [switch]$NoTunnel
)

$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
Set-Location $root

# `php artisan serve` menjalankan proses `php -S` terpisah. Tanpa variabel ini,
# proses tersebut membaca `.env` lokal ketika config cache tidak ada, sehingga
# aplikasi publik bisa diam-diam memakai database lokal.
$env:APP_ENV = 'production'

$logDir = Join-Path $root 'storage\logs'
New-Item -ItemType Directory -Force $logDir | Out-Null

# Autostart berjalan tanpa jendela; simpan error agar bisa didiagnosis.
trap {
    $message = "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] $($_.Exception.Message)"
    Add-Content -Path (Join-Path $logDir 'start-error.log') -Value $message
    Write-Host $message -ForegroundColor Red
    exit 1
}

$php = if ($env:GERCEP_PHP) { $env:GERCEP_PHP } else { 'D:\AKMAL\tools\php84\php.exe' }
$tailscale = if ($env:GERCEP_TAILSCALE) { $env:GERCEP_TAILSCALE } else { 'C:\Program Files\Tailscale\tailscale.exe' }

if (-not (Test-Path $php)) {
    throw "PHP tidak ditemukan di $php. Set GERCEP_PHP ke lokasi php.exe."
}

if (-not (Test-Path '.env.production')) {
    throw ".env.production belum ada. Salin dari .env.production.example lalu isi APP_KEY."
}

$dbFile = Join-Path $root 'database\production.sqlite'
if (-not (Test-Path $dbFile)) {
    New-Item -ItemType File -Path $dbFile | Out-Null
    Write-Host "Database baru dibuat: $dbFile"
}

# ---------------------------------------------------------------------------
# Tentukan URL publik dari Tailscale
# ---------------------------------------------------------------------------
$appUrl = 'http://127.0.0.1:' + $Port
if (-not $NoTunnel) {
    if (-not (Test-Path $tailscale)) {
        throw "Tailscale tidak ditemukan di $tailscale. Install Tailscale atau jalankan dengan -NoTunnel."
    }

    # Saat autostart, Tailscale bisa belum siap. Tunggu maksimal 5 menit.
    $status = $null
    for ($i = 0; $i -lt 30; $i++) {
        try {
            $status = & $tailscale status --json | ConvertFrom-Json
        } catch {
            $status = $null
        }

        if ($status -and $status.BackendState -eq 'Running' -and $status.Self.DNSName) {
            break
        }

        Write-Host "Menunggu Tailscale terhubung ($($i + 1)/30)..."
        Start-Sleep -Seconds 10
    }

    if (-not $status -or $status.BackendState -ne 'Running' -or -not $status.Self.DNSName) {
        throw "Tailscale belum terhubung. Buka aplikasi Tailscale dan login dulu."
    }

    $dnsName = $status.Self.DNSName.TrimEnd('.')
    $appUrl = "https://$dnsName"
}

# ---------------------------------------------------------------------------
# Sinkronkan APP_URL di .env.production
# ---------------------------------------------------------------------------
$envPath = Join-Path $root '.env.production'
$envText = Get-Content $envPath -Raw
$updated = $envText -replace '(?m)^APP_URL=.*$', "APP_URL=$appUrl"
if ($updated -ne $envText) {
    Set-Content -Path $envPath -Value $updated -Encoding ascii
    Write-Host "APP_URL diset ke $appUrl"
}

# ---------------------------------------------------------------------------
# Migrasi + cache produksi
# ---------------------------------------------------------------------------
Write-Host 'Menjalankan migrasi...'
& $php artisan migrate --force --env=production
if ($LASTEXITCODE -ne 0) { throw 'Migrasi gagal.' }

# Buat admin pertama kalau database masih kosong dan kredensial tersedia.
$admin = @{}
Get-Content $envPath | ForEach-Object {
    if ($_ -match '^([A-Z0-9_]+)=(.*)$' -and $Matches[1] -like 'INITIAL_ADMIN_*') {
        $admin[$Matches[1]] = $Matches[2]
    }
}
if ($admin['INITIAL_ADMIN_EMAIL'] -and $admin['INITIAL_ADMIN_PASSWORD']) {
    & $php artisan gercep:create-director `
        "--code=$($admin['INITIAL_ADMIN_CODE'])" `
        "--name=$($admin['INITIAL_ADMIN_NAME'])" `
        "--email=$($admin['INITIAL_ADMIN_EMAIL'])" `
        "--password=$($admin['INITIAL_ADMIN_PASSWORD'])" `
        --if-empty --env=production
    if ($LASTEXITCODE -ne 0) { throw 'Pembuatan admin pertama gagal.' }
}

Write-Host 'Membangun cache produksi...'
& $php artisan config:cache --env=production
if ($LASTEXITCODE -ne 0) { throw 'config:cache gagal.' }
if (-not (Test-Path (Join-Path $root 'bootstrap\cache\config.php'))) {
    throw 'config:cache selesai tetapi bootstrap\cache\config.php tidak ditemukan.'
}
& $php artisan route:cache --env=production
if ($LASTEXITCODE -ne 0) { throw 'route:cache gagal.' }
& $php artisan view:cache --env=production
if ($LASTEXITCODE -ne 0) { throw 'view:cache gagal.' }

# ---------------------------------------------------------------------------
# Pastikan port dipakai proses kita, lalu jalankan server
# ---------------------------------------------------------------------------
$listener = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue | Select-Object -First 1
if ($listener) {
    $proc = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)" -ErrorAction SilentlyContinue
    $isGercepServer = ($proc.CommandLine -match "-S\s+127\.0\.0\.1:$Port") -and ($proc.CommandLine -match 'server\.php')

    if (-not $isGercepServer) {
        throw "Port $Port sedang dipakai proses lain (PID $($listener.OwningProcess)): $($proc.CommandLine)"
    }

    # Hentikan proses PHP -S dan proses induk `php artisan serve`.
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
    Start-Sleep -Seconds 1
}

Write-Host "Menjalankan server di 127.0.0.1:$Port ..."
Start-Process -FilePath $php `
    -ArgumentList @('artisan', 'serve', '--env=production', '--host=127.0.0.1', "--port=$Port") `
    -WorkingDirectory $root `
    -RedirectStandardOutput (Join-Path $logDir 'server.out.log') `
    -RedirectStandardError (Join-Path $logDir 'server.err.log') `
    -WindowStyle Hidden

$healthy = $false
for ($i = 0; $i -lt 40; $i++) {
    Start-Sleep -Milliseconds 500
    try {
        $response = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/up" -UseBasicParsing -TimeoutSec 3
        if ($response.StatusCode -eq 200) { $healthy = $true; break }
    } catch {
        # server belum siap
    }
}
if (-not $healthy) {
    Get-Content (Join-Path $logDir 'server.err.log') -ErrorAction SilentlyContinue | Select-Object -Last 30
    throw "Server tidak merespons di http://127.0.0.1:$Port/up"
}

# ---------------------------------------------------------------------------
# Aktifkan Funnel (kalau belum aktif)
# ---------------------------------------------------------------------------
if (-not $NoTunnel) {
    $funnelStatus = (& $tailscale funnel status 2>&1 | Out-String)
    if ($funnelStatus -notmatch [regex]::Escape($appUrl)) {
        Write-Host 'Mengaktifkan Tailscale Funnel...'
        & $tailscale funnel --bg $Port | Out-Null
    }
}

Write-Host ''
Write-Host 'Gercep Studio siap.' -ForegroundColor Green
Write-Host "  Lokal  : http://127.0.0.1:$Port"
if (-not $NoTunnel) {
    Write-Host "  Publik : $appUrl"
    Write-Host '  Catatan: PC harus menyala dan Tailscale harus terhubung.'
}
