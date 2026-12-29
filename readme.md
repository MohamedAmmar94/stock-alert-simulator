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