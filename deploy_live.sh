#!/usr/bin/env bash
# Prime PMS: live deployment. Run from the repository root after `git push`.
#
# Needed once, in hPanel: the website pms.primebooking.com.bd, a MySQL database, and the cron line
# from README.md. The code lives in ~/domains/<site>/app; public_html is a link to app/public, so
# nothing except public/ can be opened from the web. app/.env is written by hand and never overwritten.
#
# Stops at the first failure.

set -euo pipefail

SITE="${SITE:-pms.primebooking.com.bd}"
BRANCH="prime-pms"
KEY_PATH="${KEY_PATH:-$HOME/.ssh/id_vps_deploy}"
HOME_DIR="/home/u345402313/domains/$SITE"
CODE_FROM="/home/u345402313/domains/primebooking.com.bd/prime-booking"

ssh_live() { ssh -p 65002 -i "$KEY_PATH" -o BatchMode=yes -o StrictHostKeyChecking=accept-new u345402313@31.97.238.194 "$@"; }

echo "[1/5] Checking the branch is committed and pushed..."
[ -z "$(git status --porcelain)" ] || { echo "[ERROR] Uncommitted changes."; exit 1; }
git fetch -q origin "$BRANCH"
COMMIT="$(git rev-parse HEAD)"
[ "$COMMIT" = "$(git rev-parse "origin/$BRANCH")" ] || { echo "[ERROR] HEAD is not origin/$BRANCH. Push first."; exit 1; }

echo "[2/5] Getting the code..."
ssh_live "set -e
    [ -d $HOME_DIR ] || { echo '[ERROR] $SITE does not exist yet. Add the website in hPanel.'; exit 1; }
    [ -d $HOME_DIR/app/.git ] || git clone -q -b $BRANCH --single-branch \"\$(git -C $CODE_FROM config remote.origin.url)\" $HOME_DIR/app
    [ -f $HOME_DIR/app/.env ] || { echo '[ERROR] Write $HOME_DIR/app/.env first (start from .env.example).'; exit 1; }
    cd $HOME_DIR/app
    for line in APP_ENV=production APP_DEBUG=false SESSION_SECURE_COOKIE=true; do
        grep -qx \"\$line\" .env || { echo \"[ERROR] app/.env must contain \$line\"; exit 1; }
    done
    grep -q '^APP_KEY=base64:' .env || { echo '[ERROR] app/.env has no APP_KEY. Run: php artisan key:generate --show'; exit 1; }
    grep -q '^APP_URL=https://' .env || { echo '[ERROR] APP_URL in app/.env must start with https://'; exit 1; }"

echo "[3/5] Backing up, then updating..."
ssh_live "set -e; cd $HOME_DIR/app
    if [ -f vendor/autoload.php ] && php artisan migrate:status >/dev/null 2>&1; then php artisan pms:backup; fi
    git fetch -q origin $BRANCH && git reset -q --hard $COMMIT
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --quiet
    php artisan migrate --force
    [ -e public/storage ] || ln -s ../storage/app/public public/storage   # PHP may not make links on Hostinger
    php artisan optimize:clear -q && php artisan optimize -q"

echo "[4/5] Pointing the website at app/public..."
ssh_live "set -e; cd $HOME_DIR
    if [ ! -L public_html ]; then
        [ ! -e public_html ] || mv public_html public_html.before-pms
        ln -s app/public public_html
    fi"

echo "[5/5] Checking the site..."
for path in /up /login; do
    code="$(curl -s -o /dev/null -m 20 -w '%{http_code}' "https://$SITE$path")"
    echo "  $path -> $code"
    [ "$code" = "200" ] || { echo "[ERROR] $path answered $code"; exit 1; }
done
code="$(curl -s -o /dev/null -m 20 -w '%{http_code}' "https://$SITE/.env")"
[ "$code" != "200" ] || { echo "[ERROR] .env can be opened from the web. Take the site down."; exit 1; }
echo "Done: ${COMMIT:0:7} is live."
