#!/usr/bin/env bash
# Connect a hotel's own web address to the live PMS.   bash connect_domain.sh hotelpospbilash.com
#
# First, by hand: the domain points to this server, it is added as a website in hPanel, and its SSL
# certificate is active. The super admin writes the same address in the hotel's PMS account.
# Every address shows the same application; the application finds the hotel by the address.

set -euo pipefail

DOMAIN="${1:-}"
SITE="${SITE:-pms.primebooking.com.bd}"
KEY_PATH="${KEY_PATH:-$HOME/.ssh/id_vps_deploy}"
[[ "$DOMAIN" =~ ^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]+$ ]] || { echo "Usage: bash connect_domain.sh hotelname.com"; exit 1; }
# These have their own content: never replace it.
case "$DOMAIN" in "$SITE" | primebooking.com.bd | *.primebooking.com.bd) echo "[ERROR] This is one of our own addresses."; exit 1 ;; esac

ssh -p 65002 -i "$KEY_PATH" -o BatchMode=yes -o StrictHostKeyChecking=accept-new u345402313@31.97.238.194 "set -e
    APP=/home/u345402313/domains/$SITE/app/public; HOME_DIR=/home/u345402313/domains/$DOMAIN
    [ -d \$APP ] || { echo '[ERROR] The PMS is not live yet. Run deploy_live.sh first.'; exit 1; }
    [ -d \$HOME_DIR ] || { echo '[ERROR] Add $DOMAIN as a website in hPanel first.'; exit 1; }
    if [ \"\$(readlink \$HOME_DIR/public_html || true)\" != \"\$APP\" ]; then
        # Only an empty new website is replaced; a hotel's existing website is not.
        if [ -d \$HOME_DIR/public_html ] && [ -n \"\$(ls -A \$HOME_DIR/public_html | grep -vE '^(default.php|index.html|\.htaccess|cgi-bin|\.well-known)\$' || true)\" ]; then
            echo '[ERROR] $DOMAIN already has a website. Use another address, for example desk.$DOMAIN.'; exit 1
        fi
        [ ! -e \$HOME_DIR/public_html ] || mv \$HOME_DIR/public_html \$HOME_DIR/public_html.before-pms
        ln -s \$APP \$HOME_DIR/public_html
    fi
    cd /home/u345402313/domains/$SITE/app && php artisan pms:check-domains | grep -F '$DOMAIN: ' || echo 'No hotel has this address yet. Write it in the hotel account in Prime Booking.'"
