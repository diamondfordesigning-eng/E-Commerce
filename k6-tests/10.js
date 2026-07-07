import http from 'k6/http';

export const options = {
    vus: 10,
    iterations: 100,
};

export default function () {

    let loginRes = http.post(
        'http://127.0.0.1:8000/api/login',
        {
            name: 'emely26',
            password: 'password'
        }
    );

    let token = loginRes.json('token');

    let headers = {
        Authorization: `Bearer ${token}`
    };

    http.get(
        'http://127.0.0.1:8000/api/orders',
        { headers }
    );
}