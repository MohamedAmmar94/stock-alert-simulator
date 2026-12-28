# Benchmarks

الملف ده بيتولد بـ `report.py`، فمتعدلوش بإيدك. التحليل في `results/<stage>/notes.md`.

## single

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 100 | 4.9 | 0.00 | 0 | 500 | 99ms | 1.01s | 1.13s | 8ms | 74ms | 12 | 7 | 42 | 1020 |
| stage-1 | 100 | 4.4 | 0.00 | 0 | 500 | 111ms | 1.22s | 1.31s | 7ms | 91ms | 10 | 6 | 36 | 1986 |

## heavy

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 10 | 0.6 | 0.00 | 0 | 57000 | 1.34s | 2.98s | 3.72s | 803ms | 943ms | 9 | 82 | 39 | 1053 |
| stage-1 | 10 | 1.1 | 0.00 | 0 | 57000 | 321ms | 2.83s | 3.69s | 211ms | 370ms | 14 | 61 | 40 | 2009 |

## hot

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 10 | 1.1 | 0.00 | 0 | 57000 | 5.79s | 8.88s | 9.16s | 4.12s | 6.37s | 99 | 95 | 98 | 1156 |
| stage-1 | 10 | 2.4 | 0.00 | 0 | 57000 | 3.19s | 4.04s | 4.12s | 1.26s | 1.80s | 112 | 0 | 89 | 2043 |

## concurrent

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 1000 | 39.5 | 0.00 | 0 | 5000 | 851ms | 2.29s | 7.63s | 75ms | 152ms | 201 | 41 | 153 | 1287 |
| stage-1 | 1000 | 35.2 | 0.00 | 0 | 5000 | 1.00s | 2.29s | 7.64s | 89ms | 122ms | 202 | 31 | 152 | 2063 |

## rate-50

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 2846 | 40.9 | 7.48 | 155 | 38165 | 214ms | 8.18s | 39.45s | 9ms | 620ms | 205 | 143 | 468 | 1391 |
| stage-1 | 2492 | 21.6 | 25.72 | 508 | 32110 | 4.60s | 27.14s | 27.93s | 312ms | 488ms | 202 | 41 | 471 | 2075 |

## rate-100

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 2802 | 21.3 | 31.69 | 3003 | 33790 | 5.02s | 60.00s | 60.00s | 366ms | 1.14s | 207 | 146 | 474 | 1509 |
| stage-1 | 2637 | 20.6 | 29.84 | 3351 | 34250 | 7.72s | 60.00s | 60.00s | 355ms | 481ms | 207 | 37 | 472 | 2072 |

## rate-200

| stage | requests | ناجح/ث | فشل % | dropped | إشعارات | http med | http p95 | http p99 | proc med | proc p95 | App CPU | MySQL CPU | App MB | MySQL MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| stage-0 | 2889 | 21.6 | 33.19 | 9111 | 25250 | 5.78s | 60.00s | 60.00s | 339ms | 502ms | 206 | 87 | 469 | 1531 |
| stage-1 | 2685 | 20.6 | 33.85 | 9316 | 31930 | 12.29s | 60.00s | 60.00s | 308ms | 459ms | 201 | 52 | 471 | 2086 |
