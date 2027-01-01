#!/usr/bin/env bash
# Usage: bash run-queue.sh stage-3-wsl
set -euo pipefail

STAGE=${1:?usage: bash run-queue.sh <stage>}
OUT=results/$STAGE
WORKERS="worker0 worker1 worker2 worker3"
mkdir -p "$OUT"
art() { docker compose exec -T app php artisan "$@"; }

for t in "single single 50" "heavy heavy 50" "hot hot 50" "concurrent concurrent 50" \
         "rate-50 rate 50" "rate-100 rate 100" "rate-200 rate 200"; do
  read -r name test rate <<< "$t"
  echo "=== $name ===  dashboard: http://localhost:5665"

  docker compose stop $WORKERS
  docker compose restart app
  sleep 15
  art benchmark:queue clear
  art benchmark:warm --triggered   # لازم قبل reset
  art benchmark:reset
  docker compose start $WORKERS
  sleep 3

  ( while true; do
      docker stats --no-stream --format '{{.Name}} cpu={{.CPUPerc}} mem={{.MemUsage}}'
      sleep 2
    done ) > "$OUT/$name.stats.txt" &
  stats=$!

  docker run --rm -i --user "$(id -u):$(id -g)" --add-host=host.docker.internal:host-gateway \
    -p 5665:5665 -v "$PWD/k6:/scripts" -v "$PWD/$OUT:/results" \
    -e K6_WEB_DASHBOARD=true -e K6_WEB_DASHBOARD_PERIOD=1s \
    -e "K6_WEB_DASHBOARD_EXPORT=/results/$name.html" \
    grafana/k6 run -e TEST="$test" -e RATE="$rate" -e ENDPOINT=/api/benchmark/stock-price \
    /scripts/stock-price.js 2>&1 | tee "$OUT/$name.txt"

  # استنى لحد ما الـ workers يخلصوا الطابور
  waited=0
  while [ "$(art benchmark:queue pending | tr -d '\r')" != "0" ]; do
    sleep 3
    waited=$((waited + 3))
    if [ "$waited" -ge 900 ]; then echo "queue not drained" | tee -a "$OUT/$name.txt"; break; fi
  done

  kill "$stats" 2>/dev/null || true
  art benchmark:queue report | tee -a "$OUT/$name.txt"
done

docker run --rm --user "$(id -u):$(id -g)" -v "$PWD:/app" -w /app python:3.12-alpine python report.py