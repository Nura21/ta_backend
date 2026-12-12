import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const DEMO_EMAIL = __ENV.DEMO_EMAIL || 'admin@catalog.test';
const DEMO_PASSWORD = __ENV.DEMO_PASSWORD || 'Password123!';
const PEAK_VUS = Number(__ENV.PERF_VUS || 20);
const SUSTAINED_DURATION = __ENV.PERF_DURATION || '20s';
const P95_THRESHOLD_MS = Number(__ENV.PERF_P95_THRESHOLD_MS || 300);

export const options = {
    stages: [
        { duration: '10s', target: Math.max(1, Math.floor(PEAK_VUS / 2)) },
        { duration: SUSTAINED_DURATION, target: PEAK_VUS },
        { duration: '10s', target: 0 },
    ],
    thresholds: {
        http_req_duration: [`p(95)<${P95_THRESHOLD_MS}`],
        http_req_failed: ['rate<0.01'],
    },
};

export function setup() {
    const loginRes = http.post(
        `${BASE_URL}/api/auth/login`,
        JSON.stringify({
            email: DEMO_EMAIL,
            password: DEMO_PASSWORD,
        }),
        {
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
        }
    );

    check(loginRes, {
        'setup login returned 200': (r) => r.status === 200,
        'setup login returned access_token': (r) => Boolean(r.json('data.access_token')),
    });

    return {
        token: loginRes.json('data.access_token'),
    };
}

export default function (data) {
    const authHeaders = {
        Authorization: `Bearer ${data.token}`,
        Accept: 'application/json',
    };

    const booksRes = http.get(`${BASE_URL}/api/books?page=1&per_page=10`, {
        headers: authHeaders,
    });

    check(booksRes, {
        'GET /api/books status is 200': (r) => r.status === 200,
        'GET /api/books success is true': (r) => r.json('success') === true,
    });

    sleep(0.5);
}
