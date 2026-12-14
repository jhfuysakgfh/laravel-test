#!/usr/bin/env bash
set -e
cd /app

cat > /tmp/lms.Caddyfile <<'CADDY'
{
    admin off
    auto_https off
    frankenphp {
        php_ini upload_max_filesize 1024M
        php_ini post_max_size 1056M
        php_ini max_input_time 600
    }
}
http://:8080 {
    root * /app/public
    encode zstd gzip
    php_server {
        env HTTPS on
    }
}
CADDY

php artisan queue:work --queue=default --sleep=1 &
cleanup=$!
php artisan queue:work --queue=demo-video-reviews --sleep=1 --timeout=280 &
review=$!
php artisan queue:work demo-video-streaming --queue=demo-video-streams --sleep=1 --timeout=1860 &
stream=$!
php artisan schedule:work --verbose &
scheduler=$!
frankenphp run --config /tmp/lms.Caddyfile --adapter caddyfile &
web=$!

stop_all() {
    kill "$cleanup" "$review" "$stream" "$scheduler" "$web" 2>/dev/null || true
    wait || true
}
trap 'stop_all; exit 0' TERM INT
wait -n || true
stop_all
exit 1
