$ErrorActionPreference = "Stop"
$ProjectDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $ProjectDir

$PortBusy = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if (-not $PortBusy) {
    Write-Host "Menjalankan server lokal Laravel pada http://127.0.0.1:8000 ..." -ForegroundColor Cyan
    Start-Process -FilePath "php" -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=8000" -WorkingDirectory $ProjectDir -WindowStyle Minimized
    Start-Sleep -Seconds 2
} else {
    Write-Host "Server Laravel sudah aktif di port 8000." -ForegroundColor Green
}

$Cloudflared = Join-Path $ProjectDir "tools\cloudflared.exe"
if (-not (Test-Path $Cloudflared)) {
    Write-Error "File tools\cloudflared.exe tidak ditemukan."
}

Write-Host ""
Write-Host "Membuka link online Cloudflare Tunnel untuk Portal Keuangan UNIMUTU..." -ForegroundColor Yellow
Write-Host "Salin URL https://...trycloudflare.com yang muncul di bawah ini dan kirim ke teman Anda." -ForegroundColor Yellow
Write-Host "Biarkan jendela ini tetap terbuka selama website sedang digunakan." -ForegroundColor Gray
Write-Host ""

& $Cloudflared tunnel --url http://127.0.0.1:8000 --no-autoupdate
