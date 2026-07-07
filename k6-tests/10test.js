import http from 'k6/http';
import { check } from 'k6';
import { SharedArray } from 'k6/data';

const users = new SharedArray('users', function () {
    const data = open('../users.csv').split('\n');

    return data
        .slice(1)
        .filter(line => line.trim() !== '')
        .map(line => {
            const [name, password, productId] = line.split(',');

            return {
                name: name.trim(),
                password: password.trim(),
                productId: parseInt(productId.trim())
            };
        });
});

export const options = {
    vus: 50,
    iterations: 50,
};

export default function () {

    const user = users[(__VU - 1) % users.length];

    // Login
    let loginRes = http.post(
        'http://127.0.0.1:8000/api/login',
        {
            name: user.name,
            password: user.password
        }
    );

    check(loginRes, {
        'login success': (r) =>
            r.status === 200 || r.status === 201,
    });

    if (loginRes.status !== 200 && loginRes.status !== 201) {
        return;
    }

    let token = loginRes.json('token');

    const headers = {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
    };

    // Add To Cart
    let cartRes = http.post(
        `http://127.0.0.1:8000/api/cart/add/${user.productId}`,
        JSON.stringify({
            quantity: 1
        }),
        { headers }
    );

    check(cartRes, {
        'add to cart': (r) => r.status === 200,
    });

    // Create Order
    let orderRes = http.post(
        'http://127.0.0.1:8000/api/order',
        null,
        { headers }
    );

    check(orderRes, {
        'order created': (r) =>
            r.status === 201,
        'order locked': (r) =>
            r.status === 429,
        'order failed': (r) =>
            r.status === 500,
    });

    console.log(
        `VU ${__VU} -> CREATE ORDER (${orderRes.status})`
    );
}