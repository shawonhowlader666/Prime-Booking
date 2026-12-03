<#
.SYNOPSIS
    Prime Booking — live deployment (Hostinger), Windows PowerShell.
.DESCRIPTION
    public_html/ (what the site serves) is re-cloned by Hostinger from GitHub master on
    every push. This script checks the local branch is pushed, waits for that commit to
    reach public_html, backs up the database, runs migrations, rebuilds caches, updates
    the prime-booking/ artisan checkout and smoke-tests the site. Stops on the first error.
    Same steps as deploy_live.sh.
#>

param(
    [string]$KeyPath = "$HOME\.ssh\id_vps_deploy",
    [string]$RemoteHost = "31.97.238.194",
    [int]$Port = 65002,
    [string]$User = "u345402313",
    [string]$SiteDir = "/home/u345402313/domains/primebooking.com.bd/public_html",
    [string]$JobsDir = "/home/u345402313/domains/primebooking.com.bd/prime-booking",
    [string]$SiteUrl = "https://primebooking.com.bd"
)

$ErrorActionPreference = 'Stop'

function Invoke-Live([string]$Command) {
    # accept-new: trust the host the first time, refuse if its key ever changes.
    & ssh -p $Port -i $KeyPath -o BatchMode=yes -o StrictHostKeyChecking=accept-new "$User@$RemoteHost" $Command
    if ($LASTEXITCODE -ne 0) { throw "Remote command failed: $Command" }
}

if (-not (Test-Path $KeyPath)) { throw "SSH key not found at $KeyPath" }

Write-Host "[1/6] Checking the local branch is committed and pushed..." -ForegroundColor Green
if (git status --porcelain) { throw "Uncommitted changes. Commit first." }
git fetch -q origin master
$local = (git rev-parse HEAD).Trim()
if ($local -ne (git rev-parse origin/master).Trim()) { throw "HEAD is not origin/master. Push first." }

Write-Host "[2/6] Waiting for Hostinger to deploy $($local.Substring(0,7)) into public_html..." -ForegroundColor Green
$live = ''
for ($i = 0; $i -lt 60; $i++) {
    $live = (& ssh -p $Port -i $KeyPath -o BatchMode=yes -o StrictHostKeyChecking=accept-new "$User@$RemoteHost" "cd $SiteDir && git rev-parse HEAD" 2>$null)
    if ($live -and $live.Trim() -eq $local) { break }
    Start-Sleep -Seconds 10
}
if (-not $live -or $live.Trim() -ne $local) { throw "Live has not reached $local after 10 minutes. Check hPanel -> Git." }

Write-Host "[3/6] Backing up the database..." -ForegroundColor Green
Invoke-Live "cd $SiteDir && php artisan db:backup"

Write-Host "[4/6] Running migrations..." -ForegroundColor Green
Invoke-Live "cd $SiteDir && php artisan migrate --force"

Write-Host "[5/6] Rebuilding caches; updating the artisan checkout..." -ForegroundColor Green
Invoke-Live "cd $SiteDir && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache"
try { Invoke-Live "cd $JobsDir && git pull -q origin master" } catch { Write-Host "[WARN] prime-booking/ checkout not updated." -ForegroundColor Yellow }

Write-Host "[6/6] Smoke test..." -ForegroundColor Green
foreach ($path in '/', '/hotels', '/up', '/sitemap.xml') {
    $code = (& curl.exe -s -o NUL -w '%{http_code}' "$SiteUrl$path")
    Write-Host "  $path -> $code"
    if ($code -ne '200') { throw "$path answered $code" }
}

Write-Host "Done: live is at $($local.Substring(0,7))." -ForegroundColor Cyan
