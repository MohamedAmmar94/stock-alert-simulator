# Stock Alerts: رحلة الأداء

الهدف: الإشعار يوصل بعد تغيّر السعر بأسرع وقت (p99 أقل من ثانية).

## الداتا (ثابتة لكل المراحل)
| | العدد |
|---|---|
| users | 500,000 |
| stocks | 5,000 (السعر المبدئي 100) |
| subscriptions | 5,000,000 |
| BENCH00001 (سخن) | 570,000 اشتراك |
| BENCH00002 لـ 00100 | 20,000 لكل سهم |
| BENCH00101 لـ 05000 | 500 لكل سهم |

## المواصفات
CPU: ____ | RAM: ____ | حدود Docker: ____ | web server: ____ | MySQL: ____ | APP_DEBUG=false

## التشغيل
    php artisan benchmark:setup   # مرة واحدة
    php artisan benchmark:reset   # قبل كل اختبار
    docker run --rm -i --add-host=host.docker.internal:host-gateway -v "${PWD}/k6:/scripts" grafana/k6 run -e TEST=single /scripts/bench.js

## المراحل
| stage | التغيير | المشكلة اللي بيحلها | commit |
|---|---|---|---|
| 0 | الـ query الأصلية (chunkById) | baseline | |

## النتائج

### single: 100 تحديث، VU واحد، حوالي 5 إشعارات للتحديث
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | 101ms | ~1s | ~1s | ~2s | | | | | | | | - |

### heavy: 10 تحديثات للسهم السخن، VU واحد، حوالي 5,700 للتحديث
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | | | | | | | | | | | | - |

### hot: 10 تحديثات للسهم السخن، 10 VUs
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | | | | | | | | | | | | - |

### concurrent: 1,000 سهم مختلف، 50 VUs
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | | | | | | | | | | | | - |

### rate 50/s: 60 ثانية
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | | | | | | | | | | | | - |

### rate 100/s: 60 ثانية
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | | | | | | | | | | | | - |

### rate 200/s: 60 ثانية
| stage | med | p95 | p99 | max | req/s | failed % | dropped | إشعارات | lock waits | MySQL CPU | RAM | التحسن عن اللي قبله |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 0 | | | | | | | | | | | | - |

## ملاحظات وتحليل كل stage

### Stage 0
- single: processing_ms med 8.13ms, avg 14.68ms, p95 78.81ms, p99 103ms. فرق كبير عن زمن الـ HTTP (med 101ms).

<!-- bench:start -->
## ملخص النتائج (بيتولد بـ report.py)

### وصول الإشعار من أول استقبال السعر (p95)

| stage | single | heavy | hot | concurrent | rate-50 | rate-100 | rate-200 |
|---|---|---|---|---|---|---|---|
| stage-0 | 1.01s | 2.98s | 8.88s | 2.29s | 8.18s | 60.00s | 60.00s |
| stage-1 | 1.22s | 2.83s | 4.04s | 2.29s | 27.14s | 60.00s | 60.00s |
| stage-1-wsl | 17ms | 315ms | 2.48s | 446ms | 18ms | 18ms | 117ms |
| stage-2 | 1.46s | 3.37s | 4.57s | 2.85s | 40.32s | 60.00s | 60.00s |
| stage-2-wsl | 12ms | 270ms | 3.22s | 966ms | 17ms | 17ms | 205ms |
| stage-3-wsl | 2.47s | 4.10s | 3.02s | 4.67s | 2.86s | 2.84s | 6.42s |
| stage-3-wsl-block | 37ms | 1.87s | 856ms | 3.02s | 16ms | 27ms | 4.65s |
| stage-4a-hash | 74ms | 9.49s | 6.83s | 3.07s | 56ms | 539ms | 8.46s |
| stage-5-hash | 32ms | 9.13s | 6.68s | 3.17s | 62ms | 153ms | 9.20s |

### الانتظار في الطابور (p95)

| stage | single | heavy | hot | concurrent | rate-50 | rate-100 | rate-200 |
|---|---|---|---|---|---|---|---|
| stage-0 | - | - | - | - | - | - | - |
| stage-1 | - | - | - | - | - | - | - |
| stage-1-wsl | - | - | - | - | - | - | - |
| stage-2 | - | - | - | - | - | - | - |
| stage-2-wsl | - | - | - | - | - | - | - |
| stage-3-wsl | 2.46s | 3.93s | 2.85s | 4.65s | 2.85s | 2.83s | 6.41s |
| stage-3-wsl-block | 26ms | 1.70s | 696ms | 3.01s | 3ms | 12ms | 4.64s |
| stage-4a-hash | 64ms | 8.47s | 6.03s | 3.05s | 39ms | 513ms | 8.44s |
| stage-5-hash | 22ms | 8.22s | 5.87s | 3.16s | 44ms | 133ms | 9.19s |

### زمن السيرفس (proc median)

| stage | single | heavy | hot | concurrent | rate-50 | rate-100 | rate-200 |
|---|---|---|---|---|---|---|---|
| stage-0 | 8ms | 803ms | 4.12s | 75ms | 9ms | 366ms | 339ms |
| stage-1 | 7ms | 211ms | 1.26s | 89ms | 312ms | 355ms | 308ms |
| stage-1-wsl | 7ms | 219ms | 696ms | 12ms | 7ms | 7ms | 7ms |
| stage-2 | 9ms | 183ms | 636ms | 92ms | 392ms | 364ms | 308ms |
| stage-2-wsl | 7ms | 150ms | 291ms | 12ms | 7ms | 7ms | 7ms |
| stage-3-wsl | 9ms | 200ms | 182ms | 11ms | 9ms | 9ms | 10ms |
| stage-3-wsl-block | 11ms | 175ms | 160ms | 11ms | 6ms | 6ms | 10ms |
| stage-4a-hash | 12ms | 930ms | 910ms | 11ms | 6ms | 6ms | 11ms |
| stage-5-hash | 10ms | 911ms | 890ms | 11ms | 6ms | 7ms | 11ms |

### زمن المستخدم (http p95)

| stage | single | heavy | hot | concurrent | rate-50 | rate-100 | rate-200 |
|---|---|---|---|---|---|---|---|
| stage-0 | 1.01s | 2.98s | 8.88s | 2.29s | 8.18s | 60.00s | 60.00s |
| stage-1 | 1.22s | 2.83s | 4.04s | 2.29s | 27.14s | 60.00s | 60.00s |
| stage-1-wsl | 17ms | 315ms | 2.48s | 446ms | 18ms | 18ms | 117ms |
| stage-2 | 1.46s | 3.37s | 4.57s | 2.85s | 40.32s | 60.00s | 60.00s |
| stage-2-wsl | 12ms | 270ms | 3.22s | 966ms | 17ms | 17ms | 205ms |
| stage-3-wsl | 7ms | 118ms | 2.61s | 614ms | 9ms | 8ms | 10ms |
| stage-3-wsl-block | 7ms | 106ms | 2.67s | 494ms | 8ms | 7ms | 7ms |
| stage-4a-hash | 6ms | 165ms | 2.75s | 485ms | 10ms | 8ms | 19ms |
| stage-5-hash | 8ms | 182ms | 2.68s | 709ms | 17ms | 8ms | 56ms |

### requests ناجحة في الثانية

| stage | single | heavy | hot | concurrent | rate-50 | rate-100 | rate-200 |
|---|---|---|---|---|---|---|---|
| stage-0 | 4.9 | 0.6 | 1.1 | 39.5 | 40.9 | 21.3 | 21.6 |
| stage-1 | 4.4 | 1.1 | 2.4 | 35.2 | 21.6 | 20.6 | 20.6 |
| stage-1-wsl | 71.4 | 4.2 | 3.8 | 192.3 | 50.0 | 100.0 | 139.7 |
| stage-2 | 3.4 | 1.0 | 2.2 | 29.5 | 17.3 | 13.9 | 19.6 |
| stage-2-wsl | 76.9 | 5.3 | 3.0 | 166.7 | 50.0 | 100.0 | 138.3 |
| stage-3-wsl | 34.3 | 2.4 | 2.5 | 125.6 | 48.5 | 95.7 | 181.2 |
| stage-3-wsl-block | 155.5 | 5.1 | 3.7 | 177.1 | 50.2 | 100.4 | 186.2 |
| stage-4a-hash | 156.8 | 1.0 | 1.1 | 178.4 | 50.2 | 100.4 | 173.3 |
| stage-5-hash | 133.4 | 1.1 | 1.1 | 154.0 | 50.2 | 100.4 | 171.9 |

### نسبة الفشل %

| stage | single | heavy | hot | concurrent | rate-50 | rate-100 | rate-200 |
|---|---|---|---|---|---|---|---|
| stage-0 | 0.00 | 0.00 | 0.00 | 0.00 | 7.48 | 31.69 | 33.19 |
| stage-1 | 0.00 | 0.00 | 0.00 | 0.00 | 25.72 | 29.84 | 33.85 |
| stage-1-wsl | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 4.17 |
| stage-2 | 0.00 | 0.00 | 0.00 | 0.00 | 26.03 | 39.72 | 35.39 |
| stage-2-wsl | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 4.42 |
| stage-3-wsl | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |
| stage-3-wsl-block | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |
| stage-4a-hash | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |
| stage-5-hash | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |
<!-- bench:end -->
