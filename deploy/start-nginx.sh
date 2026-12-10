#!/bin/sh
set -eu

attempt=0
while [ "$attempt" -lt 300 ]; do
    if php -r '$socket = @fsockopen("127.0.0.1", 9000); if ($socket === false) { exit(1); } fclose($socket);' >/dev/null 2>&1; then
        sleep 0.2
        exec /usr/sbin/nginx -g "daemon off;"
    fi

    attempt=$((attempt + 1))
    sleep 0.1
done

echo "PHP-FPM did not become ready within 30 seconds" >&2
exit 1
