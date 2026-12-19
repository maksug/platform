#!/bin/sh
# Запуск веб-процессов prod-контейнера core: php-fpm в фоне + nginx на переднем
# плане (PID 1 через tini). nginx ходит к php-fpm по 127.0.0.1:9000.
set -e

php-fpm -D

# Ждём, пока php-fpm начнёт принимать соединения, чтобы nginx не отдал 502
# на самых первых запросах (в т.ч. healthcheck).
i=0
while [ "$i" -lt 30 ]; do
    if nc -z 127.0.0.1 9000 2>/dev/null; then
        break
    fi
    i=$((i + 1))
    sleep 0.5
done

exec nginx -g 'daemon off;'
