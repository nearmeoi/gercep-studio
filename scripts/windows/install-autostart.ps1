<#
.SYNOPSIS
    Mendaftarkan Gercep Studio agar otomatis berjalan saat user login.

.DESCRIPTION
    Membuat Scheduled Task atas nama user saat ini. Kalau kebijakan Windows
    menolak, script membuat shortcut di folder Startup sebagai fallback.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\install-autostart.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\windows\install-autostart.ps1 -TaskName "Gercep Studio"
#>
[CmdletBinding()]
param(
    [string]$TaskName = 'Gercep Studio'
)

$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$startScript = Join-Path $PSScriptRoot 'start.ps1'

if (-not (Test-Path $startScript)) {
    throw "Script start tidak ditemukan: $startScript"
}

$action = New-ScheduledTaskAction `
    -Execute 'powershell.exe' `
    -Argument "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$startScript`"" `
    -WorkingDirectory $root
$trigger = New-ScheduledTaskTrigger -AtLogOn
$settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -StartWhenAvailable `
    -ExecutionTimeLimit ([TimeSpan]::Zero)

try {
    Register-ScheduledTask `
        -TaskName $TaskName `
        -Action $action `
        -Trigger $trigger `
        -Settings $settings `
        -Description 'Menjalankan Gercep Studio dan Tailscale Funnel saat login.' `
        -Force | Out-Null
    Write-Host "Scheduled task '$TaskName' dibuat."
    Write-Host 'Aplikasi akan otomatis start saat user ini login.'
} catch {
    Write-Warning "Scheduled task gagal dibuat: $($_.Exception.Message)"
    Write-Host 'Membuat shortcut di folder Startup sebagai gantinya...'

    $startup = [Environment]::GetFolderPath('Startup')
    $shortcutPath = Join-Path $startup 'Gercep Studio.lnk'
    $shell = New-Object -ComObject WScript.Shell
    $shortcut = $shell.CreateShortcut($shortcutPath)
    $shortcut.TargetPath = 'powershell.exe'
    $shortcut.Arguments = "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$startScript`""
    $shortcut.WorkingDirectory = $root
    $shortcut.Description = 'Menjalankan Gercep Studio'
    $shortcut.Save()

    Write-Host "Shortcut Startup dibuat: $shortcutPath"
}
