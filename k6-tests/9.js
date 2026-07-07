import http from 'k6/http';
import { check, sleep } from 'k6';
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
    vus: 100,
    iterations: 500,
};

export default function () {

    const user = users[(__VU - 1) % users.length];

    // LOGIN
    let loginRes = http.post(
        'http://127.0.0.1:8000/api/login',
        {
            name: user.name,
            password: user.password
        }
    );

    if (loginRes.status !== 200 && loginRes.status !== 201) {
        return;
    }

    let token = loginRes.json('token');

    const headers = {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
    };

    // ==========================
    // تقسيم المستخدمين
    // ==========================

    const group = Math.floor((__VU - 1) / 20);


    // --------------------------
    // GROUP 0 → Add To Cart
    // --------------------------
    if (group === 0) {

        let res = http.post(
            `http://127.0.0.1:8000/api/cart/add/${user.productId}`,
            JSON.stringify({
                quantity: 1
            }),
            { headers }
        );

        check(res, {
            'add cart': (r) => r.status === 200
        });

        console.log(`VU ${__VU} -> ADD CART (${res.status})`);
    }

    // --------------------------
    // GROUP 1 → Update Cart
    // --------------------------
    else if (group === 1) {

        let res = http.post(
            'http://127.0.0.1:8000/api/cart/update',
            JSON.stringify({
                product_id: user.productId,
                quantity: 2
            }),
            { headers }
        );

        check(res, {
            'update cart': (r) =>
                r.status === 200 ||
                r.status === 404
        });

        console.log(`VU ${__VU} -> UPDATE CART (${res.status})`);
    }

    // --------------------------
    // GROUP 2 → Create Order
    // --------------------------
    else if (group === 2) {

        let res = http.post(
            'http://127.0.0.1:8000/api/order',
            null,
            { headers }
        );

        check(res, {
            'create order': (r) =>
                r.status === 201 ||
                r.status === 400 ||
                r.status === 429 ||
                r.status === 500
        });

        console.log(`VU ${__VU} -> CREATE ORDER (${res.status})`);
    }

    // --------------------------
    // GROUP 3 → Update Order
    // --------------------------
    else if (group === 3) {

        let ordersRes = http.get(
            'http://127.0.0.1:8000/api/orders',
            { headers }
        );

        if (ordersRes.status === 200) {

            let orders = [];

            try {
                orders = ordersRes.json();
            } catch (e) {}

            if (orders.length > 0) {

                let orderId = orders[0].id;

                let res = http.post(
                    `http://127.0.0.1:8000/api/order/update/${orderId}`,
                    JSON.stringify({
                        products: [
                            {
                                product_id: user.productId,
                                quantity: 3
                            }
                        ]
                    }),
                    { headers }
                );

                console.log(
                    `VU ${__VU} -> UPDATE ORDER (${res.status})`
                );
            }
        }
    }

    // --------------------------
    // GROUP 4 → Confirm/Cancel
    // --------------------------
    else {

        let ordersRes = http.get(
            'http://127.0.0.1:8000/api/orders',
            { headers }
        );

        if (ordersRes.status === 200) {

            let orders = [];

            try {
                orders = ordersRes.json();
            } catch (e) {}

            if (orders.length > 0) {

                let orderId = orders[0].id;

                if (__VU % 2 === 0) {

                    let res = http.patch(
                        `http://127.0.0.1:8000/api/orders/${orderId}/confirm`,
                        null,
                        { headers }
                    );

                    console.log(
                        `VU ${__VU} -> CONFIRM (${res.status})`
                    );

                } else {

                    let res = http.post(
                        `http://127.0.0.1:8000/api/order/cancel/${orderId}`,
                        null,
                        { headers }
                    );

                    console.log(
                        `VU ${__VU} -> CANCEL (${res.status})`
                    );
                }
            }
        }
    }

    sleep(1);
}