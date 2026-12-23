#!/usr/bin/env bash
# Prime Booking — live deployment (Hostinger).
#
# How the live site is updated:
#   * public_html/ is what the website serves. Hostinger re-clones it from GitHub
#     `master` on every push (git auto-deploy). This script never edits code there.
#   * prime-booking/ is a second checkout used only for artisan jobs; it is pulled too.
#
# Steps: check the local branch is pushed → wait for Hostinger to deploy that commit →
# back up the database → run migrations → rebuild caches → smoke-test the site.
# Stops at the first failure (set -e). Run from the repository root after `git push`.

set -euo pipefail

KEY_PATH="${KEY_PATH:-$HOME/.ssh/id_vps_deploy}"
REMOTE_HOST="31.97.238.194"
PORT=65002
REMOTE_USER="u345402313"
SITE_DIR="/home/u345402313/domains/primebooking.com.bd/public_html"
JOBS_DIR="/home/u345402313/domains/primebooking.com.bd/prime-booking"
SITE_URL="https://primebooking.com.bd"

# accept-new: trust the host the first time, refuse if its key ever changes.
ssh_live() { ssh -p "$PORT" -i "$KEY_PATH" -o BatchMode=yes -o StrictHostKeyChecking=accept-new "$REMOTE_USER@$REMOTE_HOST" "$@"; }

[ -f "$KEY_PATH" ] || { echo "[ERROR] SSH key not found at $KEY_PATH"; exit 1; }

echo "[1/6] Checking the local branch is committed and pushed..."
[ -z "$(git status --porcelain)" ] || { echo "[ERROR] Uncommitted changes. Commit first."; exit 1; }
git fetch -q origin master
LOCAL="$(git rev-parse HEAD)"
[ "$LOCAL" = "$(git rev-parse origin/master)" ] || { echo "[ERROR] HEAD is not origin/master. Push first."; exit 1; }

echo "[2/6] Waiting for Hostinger to deploy ${LOCAL:0:7} into public_html..."
for i in $(seq 1 60); do
    LIVE="$(ssh_live "cd $SITE_DIR && git rev-parse HEAD" 2>/dev/null || true)"
    [ "$LIVE" = "$LOCAL" ] && break
    sleep 10
done
[ "$LIVE" = "$LOCAL" ] || { echo "[ERROR] Live is still at ${LIVE:0:7} after 10 minutes. Check hPanel → Git."; exit 1; }

echo "[3/6] Backing up the database..."
ssh_live "cd $SITE_DIR && php artisan db:backup"

echo "[4/6] Running migrations..."
ssh_live "cd $SITE_DIR && php artisan migrate --force"

echo "[5/6] Rebuilding caches; updating the artisan checkout..."
ssh_live "cd $SITE_DIR && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache"
ssh_live "cd $JOBS_DIR && git pull -q --ff-only origin master && composer install --prefer-dist --no-interaction --quiet && php artisan optimize:clear -q" || echo "[WARN] prime-booking/ checkout not updated."

echo "[6/6] Smoke test..."
for path in / /hotels /up /sitemap.xml; do
    code="$(curl -s -o /dev/null -w '%{http_code}' "$SITE_URL$path")"
    echo "  $path -> $code"
    [ "$code" = "200" ] || { echo "[ERROR] $path answered $code"; exit 1; }
done

echo "Done: live is at ${LOCAL:0:7}."
