#!/bin/sh
set -eu

key_file=/data/app.key
if [ ! -s "$key_file" ]; then
    (umask 077; php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key_file.tmp")
    mv "$key_file.tmp" "$key_file"
fi
export APP_KEY="$(cat "$key_file")"

db_dir="$(dirname "$DB_DATABASE")"
mkdir -p "$db_dir"
touch "$DB_DATABASE"
chown www-data:www-data "$db_dir" "$DB_DATABASE"

docker_group="$(stat -c '%g' /var/run/docker.sock)"
setpriv --reuid=www-data --regid=www-data --groups="$docker_group" -- php artisan migrate --force

cd /app/public
exec setpriv --reuid=www-data --regid=www-data --groups="$docker_group" -- "$@"
