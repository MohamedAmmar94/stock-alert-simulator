#!/usr/bin/env bash
# Usage: bash run-all.sh stage-2-wsl
set -euo pipefail

STAGE=${1:?usage: bash run-all.sh <stage>}
APP=${APP:-app}
OUT=results/$STAGE
mkdir -p "$OUT"

for t in "single single 50" "heavy heavy 50" "hot hot 50" "concurrent concurrent 50" \
         "rate-50 rate 50" "rate-100 rate 100" "rate-200 rate 200"; do
  read -r name test rate <<< "$t"
  echo "=== $name ===  dashboard: http://localhost:5665"

  docker compose restart "$APP"
  sleep 15
  docker compose exec -T "$APP" php artisan benchmark:reset

  ( while true; do
      docker stats --no-stream --format '{{.Name}} cpu={{.CPUPerc}} mem={{.MemUsage}}'
      sleep 2
    done ) > "$OUT/$name.stats.txt" &
  stats=$!

  docker run --rm -i --user "$(id -u):$(id -g)" --add-host=host.docker.internal:host-gateway \
    -p 5665:5665 -v "$PWD/k6:/scripts" -v "$PWD/$OUT:/results" \
    -e K6_WEB_DASHBOARD=true -e K6_WEB_DASHBOARD_PERIOD=1s \
    -e "K6_WEB_DASHBOARD_EXPORT=/results/$name.html" \
    grafana/k6 run -e TEST="$test" -e RATE="$rate" /scripts/stock-price.js 2>&1 | tee "$OUT/$name.txt"

  kill "$stats" 2>/dev/null || true
done

docker run --rm --user "$(id -u):$(id -g)" -v "$PWD:/app" -w /app python:3.12-alpine python report.py