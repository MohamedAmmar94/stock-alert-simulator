#!/usr/bin/env bash
# الاستخدام: ./run-all.sh stage-0
set -euo pipefail
export MSYS_NO_PATHCONV=1   # عشان Git Bash على Windows

STAGE=${1:?usage: ./run-all.sh stage-0}
APP=${APP:-app}             # اسم خدمة Laravel في docker-compose
OUT=results/$STAGE
mkdir -p "$OUT"

run() {   # run <name> <TEST> [RATE]
  echo "=== $1 ==="
  docker compose exec -T "$APP" php artisan benchmark:reset

  ( while true; do docker stats --no-stream --format '{{.Name}} cpu={{.CPUPerc}} mem={{.MemUsage}}'; sleep 2; done ) > "$OUT/$1.stats.txt" &
  local stats=$!

  docker run --rm -i --add-host=host.docker.internal:host-gateway -v "$(pwd)/k6:/scripts" \
    grafana/k6 run -e TEST="$2" -e RATE="${3:-50}" /scripts/stock-price.js 2>&1 | tee "$OUT/$1.txt"

  kill "$stats" 2>/dev/null || true
}

run single single
run heavy heavy
run hot hot
run concurrent concurrent
run rate-50 rate 50
run rate-100 rate 100
run rate-200 rate 200