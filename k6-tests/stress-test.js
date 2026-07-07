import http from 'k6/http';
import { check, sleep } from 'k6';
import { SharedArray } from 'k6/data';

// تحميل المستخدمين من CSV
const users = new SharedArray('users', function () {
    const data = open('../users.csv').split('\n');

    return data
        .slice(1) // تجاهل رأس الجدول
        .filter(line => line.trim() !== '')
        .map(line => {
            const [name, password, productId] = line.split(',');
            return {
                name: name.trim(),
                password: password.trim(),
                productId: productId.trim()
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

    // Login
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

    // Add To Cart
    let addRes = http.post(
    `http://127.0.0.1:8000/api/cart/add/${user.productId}`,
    JSON.stringify({
        quantity: 1
    }),
    { headers }
);

check(addRes, {
    'add cart success': (r) => r.status === 200
});

    // Update Cart
    let updateCartRes = http.post(
        'http://127.0.0.1:8000/api/cart/update',
        JSON.stringify({
            product_id: parseInt(user.productId),
            quantity: 1
        }),
        { headers }
    );

    check(updateCartRes, {
        'update cart success': (r) =>
            r.status === 200 ||
            r.status === 404
    });

    // Create Order
    let orderRes = http.post(
        'http://127.0.0.1:8000/api/order',
        null,
        { headers }
    );

    check(orderRes, {
        'create order': (r) =>
            r.status === 201 ||
            r.status === 400 ||
            r.status === 429 ||
            r.status === 500
    });

    let orderId = null;

    try {
        orderId = orderRes.json('orderId');
    } catch (e) {
        orderId = null;
    }

    // Update Order
    if (orderId) {
        let updateOrderRes = http.post(
            `http://127.0.0.1:8000/api/order/update/${orderId}`,
            JSON.stringify({
                products: [
                    {
                        product_id: parseInt(user.productId),
                        quantity: 2
                    }
                ]
            }),
            { headers }
        );

        check(updateOrderRes, {
            'update order': (r) =>
                r.status === 200 ||
                r.status === 429 ||
                r.status === 500
        });
    }

    // Confirm Order
    if (orderId) {
        let confirmRes = http.patch(
            `http://127.0.0.1:8000/api/orders/${orderId}/confirm`,
            null,
            { headers }
        );

        check(confirmRes, {
            'confirm order': (r) =>
                r.status === 200 ||
                r.status === 403
        });
    }

    // Cancel Order
    if (orderId) {
        let cancelRes = http.post(
            `http://127.0.0.1:8000/api/order/cancel/${orderId}`,
            null,
            { headers }
        );

        check(cancelRes, {
            'cancel order': (r) =>
                r.status === 201 ||
                r.status === 429
        });
    }

    // Get Orders
    let getOrdersRes = http.get(
        'http://127.0.0.1:8000/api/orders',
        { headers }
    );

    check(getOrdersRes, {
        'get orders': (r) => r.status === 200
    });

    sleep(1);
}