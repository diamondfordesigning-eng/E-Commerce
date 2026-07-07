import http from 'k6/http';
import { check, sleep } from 'k6';
import { SharedArray } from 'k6/data';

// تحميل المستخدمين من CSV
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
    vus: 100,
    iterations: 100,
};

export default function () {

    // كل VU يأخذ مستخدم مختلف
    const user = users[(__VU - 1) % users.length];

    // 1) Login
    let loginRes = http.post(
        'http://127.0.0.1:8000/api/login',
        {
            name: user.name,
            password: user.password
        }
    );

    check(loginRes, {
        'login success': (r) => r.status === 201 || r.status === 200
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

    // 2) جلب orderId تلقائيًا من API
    let ordersRes = http.get(
        'http://127.0.0.1:8000/api/orders',
        { headers }
    );

    check(ordersRes, {
        'orders fetched': (r) => r.status === 200
    });

    let orders = [];

    try {
        orders = ordersRes.json();
    } catch (e) {
        orders = [];
    }

    if (!orders || orders.length === 0) {
        console.log(`VU ${__VU} → لا يوجد طلبات لهذا المستخدم`);
        return;
    }

    // أخذ أول orderId
    let orderId = orders[0].id;

    // 3) اختبار الأقفال (Optimistic + Pessimistic Locking)
    let payload = JSON.stringify({
        products: [
            {
                product_id: user.productId,
                quantity: Math.floor(Math.random() * 3) + 1
            }
        ]
    });

    let updateRes = http.post(
        `http://127.0.0.1:8000/api/order/update/${orderId}`,
        payload,
        { headers }
    );

    check(updateRes, {
        'update success (200)': (r) => r.status === 200,
        'locked (429)': (r) => r.status === 429,
        'optimistic conflict (500)': (r) => r.status === 500,
    });

    console.log(`VU ${__VU} → Status: ${updateRes.status}`);

    sleep(1);
}
