const checkoutForm = document.getElementById('demo-razorpay-test-form');
if (checkoutForm) {
    const button = checkoutForm.querySelector('button');
    const status = document.getElementById('demo-razorpay-status');
    const token = checkoutForm.elements._token.value;
    let proof;

    function showStatus(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    function loadRazorpay() {
        if (window.Razorpay) return Promise.resolve();

        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const fail = () => {
                script.remove();
                reject(new Error('Razorpay Checkout could not load. Try again.'));
            };
            script.src = checkoutForm.dataset.scriptUrl;
            script.onload = () => window.Razorpay ? resolve() : fail();
            script.onerror = fail;
            document.head.append(script);
        });
    }

    async function post(url, data = {}) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(data),
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload) throw new Error(payload?.message || 'Razorpay Test Checkout is unavailable. Try again.');
        return payload;
    }

    async function verify() {
        showStatus('Verifying your test payment…');
        try {
            const result = await post(checkoutForm.dataset.verifyUrl, proof);
            window.location.assign(result.redirect);
        } catch (error) {
            showStatus(error.message);
            button.textContent = 'Retry verification';
            button.disabled = false;
        }
    }

    checkoutForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        if (proof) {
            await verify();
            return;
        }
        try {
            showStatus('Opening Razorpay Test Checkout…');
            await loadRazorpay();
            const order = await post(checkoutForm.action);
            const checkout = new window.Razorpay({
                ...order,
                handler: payment => {
                    proof = {
                        razorpay_order_id: payment.razorpay_order_id,
                        razorpay_payment_id: payment.razorpay_payment_id,
                        razorpay_signature: payment.razorpay_signature,
                    };
                    void verify();
                },
                modal: {
                    ondismiss: () => {
                        if (proof) return;
                        showStatus('Checkout closed. You can open it again.');
                        button.disabled = false;
                    },
                },
            });
            checkout.open();
            showStatus('');
        } catch (error) {
            showStatus(error.message);
            button.disabled = false;
        }
    });
}
