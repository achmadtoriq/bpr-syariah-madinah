#!/usr/bin/env bash
set -euo pipefail

# Keep cron independent of cPanel's default PHP version.
COMPLAINT_PROJECT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$COMPLAINT_PROJECT_DIR"
COMPLAINT_PHP_BIN=""
if [[ -n "${COMPLAINT_PHP:-}" ]]; then
    COMPLAINT_PHP_BIN="$COMPLAINT_PHP"
else
    for COMPLAINT_CANDIDATE in /opt/cpanel/ea-php85/root/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php /opt/cpanel/ea-php81/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
        if [[ -x "$COMPLAINT_CANDIDATE" ]] && "$COMPLAINT_CANDIDATE" -r 'exit(PHP_VERSION_ID >= 80100 && extension_loaded("sodium") && extension_loaded("mysqli") && extension_loaded("intl") && extension_loaded("mbstring") && extension_loaded("fileinfo") ? 0 : 1);' >/dev/null 2>&1; then
            COMPLAINT_PHP_BIN="$COMPLAINT_CANDIDATE"
            break
        fi
    done
fi
if [[ -z "$COMPLAINT_PHP_BIN" ]]; then
    echo 'PHP CLI 8.1+ dengan sodium, mysqli, intl, mbstring, fileinfo belum ditemukan. Atur COMPLAINT_PHP ke path PHP hosting.' >&2
    exit 1
fi
exec "$COMPLAINT_PHP_BIN" spark complaints:sync "$@"
