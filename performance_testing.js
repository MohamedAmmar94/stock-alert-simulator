
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 50,
    duration: '1m',
};

export default function () {
    const response = http.get(
        'http://localhost:8000/api/stocks'
    );

    check(response, {
        'status is 200': (r) => r.status === 200,
    });

    sleep(1);
}
//===============Load Testing ===============//
// نفترض إننا عايزين 100 مستخدم، ونثبت الحمل لمدة دقيقتين
// export const options = {
//     stages: [
//         { duration: '30s', target: 100 },
//         { duration: '2m', target: 100 },
//         { duration: '30s', target: 0 },
//     ],
// };
//=============Stress Testing ==================//
//نزود الحمل تدريجياً
// export const options = {
//     stages: [
//         { duration: '30s', target: 100 },
//         { duration: '1m', target: 300 },
//         { duration: '1m', target: 500 },
//         { duration: '1m', target: 1000 },
//         { duration: '1m', target: 1500 },
//     ],
// };
//=======================C. Spike Testing=========================//
//هنا عايزين زيادة مفاجئة
// export const options = {
//     stages: [
//         { duration: '1m', target: 50 },
//         { duration: '10s', target: 1000 },
//         { duration: '1m', target: 1000 },
//         { duration: '10s', target: 50 },
//         { duration: '1m', target: 50 },
//     ],
// };
//====================Soak Testing=================//
//نثبت الحمل لمدة طويلة:
// export const options = {
//     vus: 200,
//     duration: '3h',
// };