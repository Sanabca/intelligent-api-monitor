#!/usr/bin/env sh
set -eu

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${RUN_KB_INGEST:-false}" = "true" ] && [ -n "${OPENAI_API_KEY:-}" ]; then
    php artisan kb:ingest || true
fi

PIDS=""

cleanup() {
    for pid in $PIDS; do
        kill -TERM "$pid" 2>/dev/null || true
    done
    wait || true
}

trap cleanup INT TERM

if [ "${RUN_QUEUE_WORKER:-true}" = "true" ]; then
    (
        trap 'exit 0' INT TERM
        while true; do
            php artisan queue:work --tries=3 --sleep=3 --max-time=3600 &
            wait $! || true
            sleep 1
        done
    ) &
    PIDS="$PIDS $!"
fi

if [ "${RUN_SCHEDULER:-true}" = "true" ]; then
    php artisan schedule:clear-cache || true
    (
        trap 'exit 0' INT TERM
        while true; do
            php artisan schedule:work &
            wait $! || true
            sleep 1
        done
    ) &
    PIDS="$PIDS $!"
fi

PORT="${PORT:-8000}"
php artisan serve --host=0.0.0.0 --port="$PORT" &
WEB_PID="$!"
PIDS="$PIDS $WEB_PID"

wait "$WEB_PID"
STATUS=$?
cleanup
exit "$STATUS"
