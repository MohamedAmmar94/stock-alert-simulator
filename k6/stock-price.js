import http from 'k6/http';
import { check } from 'k6';
import { Trend, Counter } from 'k6/metrics';
import exec from 'k6/execution';

const BASE_URL = __ENV.BASE_URL || 'http://host.docker.internal:8000';
const ENDPOINT = __ENV.ENDPOINT || '/api/benchmark/stock-price';
const TEST = __ENV.TEST || 'single';

const shared = (vus, iterations) => ({ executor: 'shared-iterations', vus, iterations, maxDuration: '15m' });
const scenarios = {
  single: shared(1, 100),     // أسهم صغيرة، واحد ورا واحد
  heavy: shared(1, 10),       // السهم السخن، واحد ورا واحد
  hot: shared(10, 10),        // السهم السخن، 10 مع بعض (lock)
  concurrent: shared(50, 1000), // 1000 سهم مختلف، 50 مع بعض
  rate: {
    executor: 'constant-arrival-rate', rate: Number(__ENV.RATE || 50), timeUnit: '1s',
    duration: '60s', preAllocatedVUs: 100, maxVUs: 1000,
  },
};

const processing = new Trend('processing_ms', true);
const matched = new Counter('matched_total');

export const options = {
  scenarios: { [TEST]: scenarios[TEST] },
  summaryTrendStats: ['avg', 'med', 'p(95)', 'p(99)', 'max'],
  summaryTimeUnit: 'ms',
};

export default function () {
  const i = exec.scenario.iterationInTest;
  let n = 101 + i;                          // single و concurrent
  if (TEST === 'heavy' || TEST === 'hot') n = 1;
  if (TEST === 'rate') n = 1 + (i % 5000);

  const res = http.post(
    `${BASE_URL}${ENDPOINT}`,
    JSON.stringify({ symbol: 'BENCH' + String(n).padStart(5, '0'), change: 1 }),
    { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } }
  );

  if (check(res, { accepted: (r) => r.status === 200 || r.status === 202 }) && res.status === 200) {
    processing.add(res.json('processing_ms'));
    matched.add(res.json('matched_subscriptions'));
  }
}
/*
docker run --rm -i -p 5665:5665 --add-host=host.docker.internal:host-gateway -e K6_WEB_DASHBOARD=true -e K6_WEB_DASHBOARD_PERIOD=1s -e K6_WEB_DASHBOARD_EXPORT=/scripts/report.html -v "${PWD}/k6:/scripts" grafana/k6 run -e TEST=single /scripts/stock-price.js
*/

// import http from 'k6/http';
// import { check } from 'k6';
// import { Trend } from 'k6/metrics';
// import exec from 'k6/execution';

// const processingTime = new Trend('processing_ms', true);

// const BASE_URL = __ENV.BASE_URL || 'http://host.docker.internal:8000';

// export const options = {
//     scenarios: {
//         stock_updates: {
//             executor: 'shared-iterations',//معناها اننا هنوزع ال iteration على الvus كلهم 
//             vus: 1,//virtual users
//             iterations: 100,//إجمالي عدد مرات تنفيذ default function هو 30 مرة، على كل الـ VUs مع بعض
//             maxDuration: '2m',//ده أقصى وقت مسموح للـ Scenario عشان يكمّل الـ 30 Iterations. 2 minutes
//         },
//     },

//     thresholds: {
//         http_req_failed: ['rate<0.01'],//نسبة الفشل المتوقعه تكون اقل من 1%
//     },
// };

// export default function () {
//     // Each iteration updates a different stock.
//     //exec.scenario.iterationInTest بترجع رقم الiteration بداية من 0 
//     const stockNumber = exec.scenario.iterationInTest + 1;

//     const symbol = `BENCH${String(stockNumber).padStart(3, '0')}`;


//     const payload = JSON.stringify({
//         symbol: symbol,
//         // symbol: "BENCH001",
//         change: 25,
//         chunk: 1000,
//     });

//     const response = http.post(
//         `${BASE_URL}/api/benchmark/stock-price`,
//         payload,
//         {
//             headers: {
//                 'Content-Type': 'application/json',
//                 Accept: 'application/json',
//             },
//             tags: {
//                 endpoint: 'stock-price-update',
//             },
//         }
//     );
// console.log(
//     `Status: ${response.status} | ` +
//     `Error: ${response.error} | ` +
//     `Error Code: ${response.error_code} | ` +
//     `Body: ${response.body}`
// );
//     const success = check(response, {
//         'status is 200': (r) => r.status === 200,
//         'response has processing time': (r) => {
//             try {
//                 return typeof r.json('processing_ms') === 'number';
//             } catch (_) {
//                 return false;
//             }
//         },
//     });

//     if (success) {
//         processingTime.add(response.json('processing_ms'));
//     }
// }
