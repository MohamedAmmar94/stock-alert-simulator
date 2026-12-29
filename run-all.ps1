# Usage: .\run-all.ps1 stage-0
param(
    [Parameter(Mandatory = $true)][string]$Stage,
    [string]$App = "app"   # Laravel service name in docker-compose
)

$out = "results/$Stage"
New-Item -ItemType Directory -Force -Path $out | Out-Null

$tests = @(
    @("single", "single", 50), @("heavy", "heavy", 50), @("hot", "hot", 50),
    @("concurrent", "concurrent", 50), @("rate-50", "rate", 50),
    @("rate-100", "rate", 100), @("rate-200", "rate", 200)
)

foreach ($t in $tests) {
    $name, $test, $rate = $t
    Write-Host "=== $name ===  dashboard: http://localhost:5665"

    # kill leftover requests from the previous test
    docker compose restart $App
    Start-Sleep -Seconds 15

    docker compose exec -T $App php artisan benchmark:reset
    if ($LASTEXITCODE -ne 0) { Write-Host "Reset failed, stopping."; exit 1 }

    $stats = Start-Job -ScriptBlock {
        while ($true) {
            docker stats --no-stream --format "{{.Name}} cpu={{.CPUPerc}} mem={{.MemUsage}}"
            Start-Sleep -Seconds 2
        }
    }

    docker run --rm -i --add-host=host.docker.internal:host-gateway -v "${PWD}/k6:/scripts" `
        -p 5665:5665 -v "${PWD}/${out}:/results" `
        -e K6_WEB_DASHBOARD=true -e K6_WEB_DASHBOARD_PERIOD=1s -e "K6_WEB_DASHBOARD_EXPORT=/results/$name.html" `
        grafana/k6 run -e TEST=$test -e RATE=$rate /scripts/stock-price.js 2>&1 | Tee-Object -FilePath "$out/$name.txt"

    Stop-Job $stats
    Receive-Job $stats | Set-Content "$out/$name.stats.txt"
    Remove-Job $stats
}

docker run --rm -v "${PWD}:/app" -w /app python:3.12-alpine python report.py
