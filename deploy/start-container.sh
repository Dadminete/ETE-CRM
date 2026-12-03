#!/bin/sh
set -eu

: "${PORT:=80}"
export PORT

view_path="${VIEW_COMPILED_PATH:-/tmp/ete-crm/views}"
mkdir -p "$view_path"
chown -R www-data:www-data "$view_path"
envsubst '${PORT}' \
    < /etc/nginx/templates/default.conf.template \
    > /etc/nginx/conf.d/default.conf

exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
