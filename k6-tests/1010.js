import http from 'k6/http';
import { check } from 'k6';

export const options = {
    vus: 50,
    iterations: 50,
};

export default function () {

    let res = http.post(
        'http://127.0.0.1:8000/api/test-stock/1'
    );

    check(res, {
        'success': (r) => r.status === 200
    });

    console.log(`VU ${__VU} -> ${res.status}`);
}